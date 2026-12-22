<?php

namespace App\Http\Controllers\Coordinator;

use App\Http\Controllers\Controller;
use App\Enums\UserRole;
use App\Models\AttendanceLog;
use App\Models\Company;
use App\Models\Evaluation;
use App\Models\Placement;
use App\Models\Requirement;
use App\Models\RequirementSubmission;
use App\Models\Student;
use App\Support\Clearance;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class ReportController extends Controller
{
    public const REPORTS = [
        'student-progress' => ['Student progress',   'Hours rendered, progress and risk level for every student.'],
        'placements'       => ['Placements',         'Every placement with company and dates.'],
        'requirements'     => ['Requirements',       'One-time requirement compliance and DTR / weekly report backlog per student.'],
        'evaluations'      => ['Evaluations',        'Evaluation status and scores by term.'],
        'monitoring'       => ['Monitoring',         'Faculty monitoring visits and each student\'s standing.'],
        'attendance'       => ['Attendance',         'Days logged, verified and awaiting verification, late and absent days, and hours per student.'],
        'completion'       => ['Completion',         'Hours, requirements and evaluation clearance, and who has completed OJT.'],
    ];

    /** The column a report can be filtered by: [label, column index] */
    private const FILTERS = [
        'student-progress' => ['Risk', 7],
        'placements'       => ['Status', 5],
        'evaluations'      => ['Status', 4],
        'monitoring'       => ['Standing', 4],
        'completion'       => ['Status', 7],
    ];

    private const PER_PAGE = 25;

    public function index(Request $request)
    {
        $key = array_key_exists($request->query('report'), self::REPORTS) ? $request->query('report') : 'student-progress';

        [$headings, $all] = $this->build($key, $request);
        $options = isset(self::FILTERS[$key])
            ? collect($all)->pluck(self::FILTERS[$key][1])->filter(fn ($v) => $v !== '' && $v !== null)->unique()->sort()->values()->all()
            : [];
        $rows = $this->narrow($all, $key, $request);

        $page  = max(1, (int) $request->query('page', 1));
        $paged = new LengthAwarePaginator(
            array_slice($rows, ($page - 1) * self::PER_PAGE, self::PER_PAGE), count($rows), self::PER_PAGE, $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $own      = $this->ownStudentIds($request);   // a faculty supervisor's figures cover only their assigned students
        $oneTime  = Requirement::with('programs:id')->where('recurrence', 'none')->where('is_required', true)->get();
        $programs = Student::when($own !== null, fn ($q) => $q->whereIn('id', $own))->pluck('program_id', 'id');
        $pairs    = $oneTime->sum(fn ($r) => $programs->filter(fn ($p) => $r->appliesToProgram($p ? (int) $p : null))->count());
        $approved = RequirementSubmission::where('status', 'approved')->whereIn('requirement_id', $oneTime->pluck('id'))
            ->when($own !== null, fn ($q) => $q->whereIn('student_id', $own))
            ->get(['requirement_id', 'student_id'])
            ->filter(fn ($sub) => $oneTime->firstWhere('id', $sub->requirement_id)?->appliesToProgram(($programs[$sub->student_id] ?? null) ? (int) $programs[$sub->student_id] : null))->count();
        $active   = Company::where('is_active', true);

        return view('coordinator.reports.index', [
            'snapshot' => [
                'trainees'   => Student::whereNotNull('company_id')->when($own !== null, fn ($q) => $q->whereIn('id', $own))->count(),
                'companies'  => $own !== null ? Student::whereIn('id', $own)->whereNotNull('company_id')->distinct()->count('company_id') : (clone $active)->count(),
                'compliance' => $pairs ? round($approved / $pairs * 100) : 0,
                'rating'     => (clone $active)->whereNotNull('rating')->avg('rating'),
            ],
            'key'         => $key,
            'reports'     => self::REPORTS,
            'headings'    => $headings,
            'rows'        => $paged,
            'total'       => count($rows),
            'unfiltered'  => count($all),
            'filterLabel' => self::FILTERS[$key][0] ?? null,
            'options'     => $options,
            'q'           => trim((string) $request->query('q')),
            'status'      => (string) $request->query('status', ''),
            'from'        => $request->query('from'),
            'to'          => $request->query('to'),
            'exportQuery' => array_filter($request->only(['q', 'status', 'from', 'to']), fn ($v) => $v !== null && $v !== ''),
        ]);
    }

    /** Search text (any column) and the report's own filter, applied to a report's rows */
    private function narrow(array $rows, string $key, Request $request): array
    {
        $q      = mb_strtolower(trim((string) $request->query('q')));
        $status = (string) $request->query('status', '');
        $col    = self::FILTERS[$key][1] ?? null;

        return array_values(array_filter($rows, function (array $row) use ($q, $status, $col) {
            if ($status !== '' && $col !== null && (string) ($row[$col] ?? '') !== $status) {
                return false;
            }

            return $q === '' || collect($row)->contains(fn ($cell) => str_contains(mb_strtolower((string) $cell), $q));
        }));
    }

    /** Faculty supervisors only see their own students; everyone else sees every student they can open */
    private function ownStudentIds(Request $request): ?array
    {
        $user = $request->user();

        return $user->role === UserRole::FacultySupervisor
            ? Student::where('faculty_id', $user->id)->pluck('id')->all()
            : null;
    }

    public function download(Request $request, string $report)
    {
        abort_unless(array_key_exists($report, self::REPORTS), 404);

        $format = in_array($request->query('format'), ['csv', 'xlsx', 'pdf'], true) ? $request->query('format') : 'csv';

        [$headings, $rows] = $this->build($report, $request);
        $rows = $this->narrow($rows, $report, $request);   // the export follows the search and filters on screen
        $title = self::REPORTS[$report][0];
        $name  = $report . '-' . today()->toDateString();

        if ($format === 'pdf') {
            abort_unless(class_exists(\Barryvdh\DomPDF\Facade\Pdf::class), 501, 'PDF export needs the dompdf package: run "composer require barryvdh/laravel-dompdf".');

            return \Barryvdh\DomPDF\Facade\Pdf::loadView('coordinator.reports.pdf', [
                'title' => $title, 'headings' => $headings, 'rows' => $rows, 'generated' => now(),
            ])->setPaper('a4', 'landscape')->download($name . '.pdf');
        }

        if ($format === 'xlsx') {
            abort_unless(class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class), 501, 'Excel export needs PhpSpreadsheet: run "composer require phpoffice/phpspreadsheet".');

            return response()->streamDownload(function () use ($headings, $rows, $title) {
                $book  = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
                $sheet = $book->getActiveSheet();
                $sheet->setTitle(mb_substr($title, 0, 31));

                foreach ($headings as $c => $h) {
                    $sheet->setCellValueExplicit([$c + 1, 1], (string) $h, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    $sheet->getColumnDimensionByColumn($c + 1)->setAutoSize(true);
                }
                $sheet->getStyle([1, 1, max(1, count($headings)), 1])->getFont()->setBold(true);

                foreach ($rows as $r => $row) {
                    foreach (array_values($row) as $c => $v) {
                        // Text is stored as text, so user-entered "=..." can never run as a formula
                        if (is_int($v) || is_float($v)) {
                            $sheet->setCellValue([$c + 1, $r + 2], $v);
                        } else {
                            $sheet->setCellValueExplicit([$c + 1, $r + 2], (string) $v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                        }
                    }
                }

                (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
            }, $name . '.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        }

        $filename = $name . '.csv';

        return response()->streamDownload(function () use ($headings, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // UTF-8 BOM so Excel reads accents correctly
            fputcsv($out, $headings);

            foreach ($rows as $row) {
                // Stop spreadsheet formula injection from user-entered text
                fputcsv($out, array_map(
                    fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v,
                    $row,
                ));
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: string[], 1: array<int, array<int, mixed>>} */
    private function build(string $key, Request $request): array
    {
        $own = $this->ownStudentIds($request);
        $students = fn () => Student::query()->when($own !== null, fn ($q) => $q->whereIn('id', $own));
        $byStudent = fn ($q) => $own !== null ? $q->whereIn('student_id', $own) : $q;

        return match ($key) {
            'student-progress' => [
                ['Student no.', 'Name', 'Program', 'Company', 'Hours rendered', 'Hours required', 'Progress %', 'Risk'],
                $students()->with(['company', 'program'])->orderBy('last_name')->orderBy('first_name')->get()
                    ->map(fn ($s) => [
                        $s->student_number, $s->full_name, $s->program?->code ?? '', $s->company?->name ?? 'Unplaced',
                        $s->rendered_hours, $s->required_hours, $s->progress, $s->risk_level->label(),
                    ])->all(),
            ],

            'placements' => [
                ['Student no.', 'Name', 'Company', 'Start', 'End', 'Status'],
                $byStudent(Placement::with(['student', 'company']))->orderByDesc('start_date')->get()
                    ->map(fn ($p) => [
                        $p->student->student_number, $p->student->full_name, $p->company->name,
                        $p->start_date->toDateString(), $p->end_date?->toDateString() ?? '', ucfirst($p->status),
                    ])->all(),
            ],

            'requirements' => $this->requirementsReport($own),

            'attendance' => $this->attendanceReport($own, $request),

            'completion' => $this->completionReport($own),

            'monitoring' => [
                ['Student no.', 'Name', 'Date', 'Type', 'Standing', 'Faculty supervisor', 'Findings', 'Recommendations'],
                $byStudent(\App\Models\MonitoringReport::with(['student', 'author'])->whereIn('student_id', Student::select('id')))->latest('visit_date')->get()   // only students this person may see (a coordinator's own college)
                    ->map(fn ($m) => [
                        $m->student->student_number, $m->student->full_name, $m->visit_date->toDateString(),
                        \App\Models\MonitoringReport::MODES[$m->mode] ?? $m->mode,
                        \App\Models\MonitoringReport::STANDINGS[$m->standing][0] ?? $m->standing,
                        $m->author->full_name, $m->findings, $m->recommendations ?? '',
                    ])->all(),
            ],

            'evaluations' => [
                ['Student no.', 'Name', 'Term', 'Evaluator', 'Status', 'Score', 'Due', 'Submitted'],
                $byStudent(Evaluation::with('student'))->orderBy('term')->get()
                    ->map(fn ($e) => [
                        $e->student->student_number, $e->student->full_name, ucfirst($e->term), $e->evaluator_name ?? '',
                        $e->status->label(), $e->score ?? '', $e->due_on?->toDateString() ?? '', $e->submitted_on?->toDateString() ?? '',
                    ])->all(),
            ],
        };
    }

    private function requirementsReport(?array $own): array
    {
        $oneTimeAll = Requirement::with('programs:id')->where('recurrence', 'none')->where('is_required', true)->get();
        $subs    = RequirementSubmission::whereIn('requirement_id', $oneTimeAll->pluck('id'))->get()->groupBy('student_id');
        $starts  = Placement::active()->pluck('start_date', 'student_id');
        $recurringAll = Requirement::with('programs:id')->where('recurrence', '!=', 'none')->get();
        $recSubs   = RequirementSubmission::whereIn('requirement_id', $recurringAll->pluck('id'))->get()->groupBy('student_id');

        $rows = Student::query()->when($own !== null, fn ($q) => $q->whereIn('id', $own))->orderBy('last_name')->orderBy('first_name')->get()->map(function ($s) use ($oneTimeAll, $subs, $starts, $recurringAll, $recSubs) {
            $oneTime   = $oneTimeAll->filter(fn ($r) => $r->appliesTo($s));
            $recurring = $recurringAll->filter(fn ($r) => $r->appliesTo($s));
            $mine      = $subs->get($s->id, collect())->whereIn('requirement_id', $oneTime->pluck('id'));
            $overdue  = 0;

            foreach ($recurring as $req) {
                $done = $recSubs->get($s->id, collect())->where('requirement_id', $req->id)->pluck('period');
                $overdue += count(\App\Support\RequirementSchedule::missing($req, $starts[$s->id] ?? null, $done));
            }

            return [
                $s->student_number,
                $s->full_name,
                $mine->where('status', 'approved')->count() . ' / ' . $oneTime->count(),
                $mine->where('status', 'submitted')->count(),
                $mine->where('status', 'rejected')->count(),
                $overdue,
            ];
        })->all();

        return [
            ['Student no.', 'Name', 'One-time approved', 'Awaiting review', 'Rejected', 'Overdue DTR / weekly reports'],
            $rows,
        ];
    }

    /** Per student: how many days were logged, how many the supervisor verified, and the hours behind them. Optional date range. */
    private function attendanceReport(?array $own, Request $request): array
    {
        $from = $this->date($request->query('from'));
        $to   = $this->date($request->query('to'));

        $logs = AttendanceLog::query()
            ->when($own !== null, fn ($q) => $q->whereIn('student_id', $own))
            ->when($from, fn ($q) => $q->whereDate('log_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('log_date', '<=', $to))
            ->get()->groupBy('student_id');

        $rows = Student::with(['company', 'program'])->when($own !== null, fn ($q) => $q->whereIn('id', $own))
            ->orderBy('last_name')->orderBy('first_name')->get()
            ->map(function (Student $s) use ($logs) {
                $mine     = $logs->get($s->id, collect());
                $verified = $mine->filter(fn ($l) => $l->verified_at && ! $l->is_flagged);
                $waiting  = $mine->filter(fn ($l) => ! $l->verified_at && ! $l->is_flagged && $l->time_out);

                return [
                    $s->student_number, $s->full_name, $s->program?->code ?? '', $s->company?->name ?? 'Unplaced',
                    $mine->count(), $verified->count(), $waiting->count(), $mine->where('is_flagged', true)->count(),
                    $mine->where('status', 'late')->count(), $mine->where('status', 'absent')->count(),
                    round((float) $verified->sum('hours'), 1), round((float) $waiting->sum('hours'), 1),
                    $mine->sortByDesc('log_date')->first()?->log_date->toDateString() ?? '',
                ];
            })->all();

        return [
            ['Student no.', 'Name', 'Program', 'Company', 'Days logged', 'Verified', 'Awaiting verification', 'Flagged', 'Late', 'Absent', 'Verified hours', 'Hours awaiting', 'Last log'],
            $rows,
        ];
    }

    /** Clearance for every student: hours, requirements, evaluation, and whether OJT is recorded as completed */
    private function completionReport(?array $own): array
    {
        $rows = Student::with(['company', 'program'])->when($own !== null, fn ($q) => $q->whereIn('id', $own))
            ->orderBy('last_name')->orderBy('first_name')->get()
            ->map(function (Student $s) {
                $c = Clearance::check($s);

                return [
                    $s->student_number, $s->full_name, $s->program?->code ?? '', $s->company?->name ?? 'Unplaced',
                    $c['hours']['detail'], $c['requirements']['detail'], $c['evaluation']['detail'],
                    $s->completed_at ? 'Completed' : ($c['ready'] ? 'Ready to complete' : 'Not ready'),
                    $s->completed_at?->toDateString() ?? '',
                ];
            })->all();

        return [
            ['Student no.', 'Name', 'Program', 'Company', 'Hours', 'Requirements', 'Evaluation', 'Status', 'Completed on'],
            $rows,
        ];
    }

    private function date(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}

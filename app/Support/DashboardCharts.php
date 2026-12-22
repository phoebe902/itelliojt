<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\{Application, AttendanceCorrection, AttendanceLog, AuditLog, College, Company, CompanyRating, Evaluation, MonitoringReport, Placement, RequirementSubmission, RiskSnapshot, Student, User, WeeklyTask};
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

/**
 * Charts for each role's dashboard, drawn by dashboard/_chart.blade.php.
 * Types: line, split (stacked rows), columns (grouped bars), grid (heatmap).
 */
class DashboardCharts
{
    private const GOOD = '#10b981';
    private const WARN = '#fbbf24';
    private const BAD = '#f43f5e';
    private const INFO = '#2563eb';
    private const MUTED = '#cbd5e1';

    public static function for(UserRole $role, User $user): array
    {
        return match ($role) {
            UserRole::Student           => $user->student ? self::student($user->student) : [],
            UserRole::CompanySupervisor => $user->company_id ? self::company($user->company_id) : [],
            UserRole::FacultySupervisor => self::faculty($user),
            UserRole::Coordinator       => self::coordinator(),
            UserRole::Administrator     => self::administrator(),
        };
    }

    private static function student(Student $s): array
    {
        $logs = AttendanceLog::where('student_id', $s->id)->where('is_flagged', false)->get(['log_date', 'hours']);
        $place = Placement::active()->where('student_id', $s->id)->first();
        $sum = fn ($from, $to) => (float) $logs->filter(fn ($l) => Carbon::parse($l->log_date)->betweenIncluded($from, $to))->sum('hours');
        $charts = [];

        if ($place?->start_date && $place->end_date) {
            $start = Carbon::parse($place->start_date)->startOfDay();
            $end = Carbon::parse($place->end_date)->endOfDay();
            $carried = (float) $s->carried_hours;
            $length = max(1, $start->diffInDays($end));
            $labels = $actual = $needed = [];
            for ($d = $start->copy(); ; $d->addWeek()) {
                $at = $d->copy()->min($end);
                $labels[] = $at->format('M j');
                $needed[] = round($carried + max(0, $s->required_hours - $carried) * min(1, $start->diffInDays($at) / $length), 1);
                if ($d->lte(now())) {
                    $actual[] = round($carried + $sum($start, $d->copy()->addDays(6)->endOfDay()), 1);
                }
                if ($at->gte($end)) {
                    break;
                }
            }
            $charts[] = self::chart('line', 'Hours over time', 'Your total against the pace needed to finish on time', [
                'span' => 3, 'labels' => $labels,
                'series' => [['Your hours', self::INFO, $actual], ['Needed pace', self::MUTED, $needed]],
            ]);
        }

        $weeks = collect(range(7, 0))->map(function ($i) use ($sum) {
            $from = now()->subWeeks($i)->startOfWeek();

            return [$from->format('M j'), [$sum($from, $from->copy()->endOfWeek()), 40]];
        });
        $charts[] = self::chart('columns', 'Weekly hours', 'Last 8 weeks against 40 expected', [
            'span' => 2, 'keys' => [['Rendered', self::INFO], ['Expected', self::MUTED]], 'rows' => $weeks->all(),
        ]);

        $tasks = WeeklyTask::where('student_id', $s->id)->get()->countBy(fn ($t) => $t->status === 'in_progress' && Carbon::parse($t->due_on)->lt(today()) ? 'overdue' : $t->status);
        $url = self::url('student.tasks.index');
        $charts[] = self::chart('split', 'Task status', 'Your weekly tasks', ['rows' => $tasks->isEmpty() ? [] : [['All tasks', [
            ['Approved', $tasks->get('approved', 0), self::GOOD, $url],
            ['Submitted', $tasks->get('submitted', 0), self::INFO, $url],
            ['In progress', $tasks->get('in_progress', 0), '#7dd3fc', $url],
            ['Revision', $tasks->get('revision', 0), self::WARN, $url],
            ['Overdue', $tasks->get('overdue', 0), self::BAD, $url],
            ['Upcoming', $tasks->get('upcoming', 0), self::MUTED, $url],
        ]]]]);

        return $charts;
    }

    private static function company(int $companyId): array
    {
        $interns = Student::where('company_id', $companyId)->orderBy('last_name')->get();
        $ids = $interns->pluck('id');
        $days = collect(range(13, 0))->map(fn ($i) => today()->subDays($i));
        $logs = AttendanceLog::whereIn('student_id', $ids)->where('log_date', '>=', $days->first()->toDateString())->get()
            ->keyBy(fn ($l) => $l->student_id . '|' . Carbon::parse($l->log_date)->toDateString());

        $heat = $interns->map(fn ($s) => [$s->full_name, $days->map(function ($d) use ($s, $logs) {
            $log = $logs->get($s->id . '|' . $d->toDateString());
            [$label, $color] = match (true) {
                $log?->status === 'late'            => ['Late', self::WARN],
                $log?->status === 'absent'          => ['Absent', self::BAD],
                (bool) $log                         => ['Present', self::GOOD],
                ! WorkCalendar::canWork($s, $d)     => ['Rest day', '#f1f5f9'],
                default                             => ['No log', self::MUTED],
            };

            return [$d->format('M j') . ': ' . $label, $color];
        })->all()])->all();

        $pace = $interns->map(function ($s) {
            $end = Placement::active()->where('student_id', $s->id)->first()?->end_date;
            $h = app(ProgressForecast::class)->hours($s, $end ? Carbon::parse($end) : null);
            $left = max(0, $s->required_hours - $h['verified']);
            $need = $end && $h['workdaysLeft'] ? round($left / $h['workdaysLeft'] * 5, 1) : null;
            $now = round($h['pace'] * 5, 1);

            return [$s->full_name, [$now, $need ?? 0]];
        });

        $queue = fn ($q, $column = 'created_at') => (clone $q)->get([$column])->countBy(function ($r) use ($column) {
            $age = Carbon::parse($r->$column)->diffInDays(now());

            return $age < 3 ? 0 : ($age < 7 ? 1 : 2);
        });
        $row = function (string $label, $counts, string $route) {
            $url = self::url($route);

            return [$label, [['Under 3 days', $counts->get(0, 0), self::GOOD, $url], ['3 to 7 days', $counts->get(1, 0), self::WARN, $url], ['Over 7 days', $counts->get(2, 0), self::BAD, $url]]];
        };

        return [
            self::chart('grid', 'Attendance, last 14 days', 'Green present, amber late, red absent, grey no log, pale rest day', [
                'span' => 3, 'columns' => $days->map(fn ($d) => $d->format('j'))->all(), 'rows' => $heat,
            ]),
            self::chart('columns', 'Weekly pace per intern', 'Current hours a week against the hours needed to finish on time', [
                'span' => 2, 'keys' => [['Current pace', self::INFO], ['Needed', self::MUTED]], 'rows' => $pace->all(),
            ]),
            self::chart('split', 'Review queue', 'How long items have been waiting', ['rows' => [
                $row('Attendance logs', $queue(AttendanceLog::whereIn('student_id', $ids)->whereNull('verified_at')->where('is_flagged', false)), 'supervisor.attendance.index'),
                $row('Weekly tasks', $queue(WeeklyTask::whereIn('student_id', $ids)->where('status', 'submitted'), 'updated_at'), 'supervisor.assigntasks.index'),
                $row('Corrections', $queue(AttendanceCorrection::whereIn('student_id', $ids)->where('status', 'pending')), 'supervisor.corrections.index'),
            ]]),
        ];
    }

    private static function riskSegments($students, array $params, string $route): array
    {
        $counts = $students->countBy(fn ($s) => $s->risk_level?->value ?? 'none');

        return collect([['on_track', 'On track', self::GOOD], ['medium', 'Medium', self::WARN], ['high', 'High', self::BAD], ['none', 'Not rated', self::MUTED]])
            ->map(fn ($r) => [$r[1], $counts->get($r[0], 0), $r[2], self::url($route, $params + ($r[0] === 'none' ? [] : ['risk' => $r[0]]))])->all();
    }

    private static function faculty(User $user): array
    {
        $mine = Student::where('faculty_id', $user->id)->orderBy('last_name')->get();
        if ($mine->isEmpty()) {
            return [];
        }
        $snaps = RiskSnapshot::whereIn('student_id', $mine->pluck('id'))->where('snapshot_date', '>=', today()->subDays(21)->toDateString())
            ->orderByDesc('snapshot_date')->get()->groupBy('student_id');
        $visits = MonitoringReport::whereIn('student_id', $mine->pluck('id'))->orderByDesc('visit_date')->get()->groupBy('student_id');
        $cut = today()->subDays(7);

        $grid = $mine->map(function ($s) use ($snaps, $visits, $cut) {
            $list = $snaps->get($s->id, collect());
            $now = $list->first();
            $then = $list->first(fn ($x) => Carbon::parse($x->snapshot_date)->lte($cut));
            $diff = $now && $then ? $now->score - $then->score : null;
            $trend = match (true) {
                $diff === null => ['No earlier snapshot', '#f1f5f9', '–'],
                $diff > 0      => ["Risk up {$diff} points", self::BAD, '↑'],
                $diff < 0      => ['Risk down ' . abs($diff) . ' points', self::GOOD, '↓'],
                default        => ['No change', self::MUTED, '='],
            };
            $last = $visits->get($s->id)?->first();
            $visit = $last
                ? ['Last visit ' . Carbon::parse($last->visit_date)->format('M j'), Carbon::parse($last->visit_date)->gte(today()->subDays(14)) ? self::GOOD : self::WARN, '✓']
                : ['Not visited yet', self::BAD, '✕'];

            return [$s->full_name, [$trend, $visit]];
        });

        return [
            self::chart('split', 'Risk breakdown', 'Your assigned interns', ['rows' => [['Interns', self::riskSegments($mine, [], 'faculty.students.index')]]]),
            self::chart('grid', 'Risk trend and visit coverage', 'Change since last week. Visits: green recent, amber over 14 days, red none', [
                'span' => 2, 'columns' => ['Risk', 'Visit'], 'rows' => $grid->all(),
            ]),
        ];
    }

    private static function coordinator(): array
    {
        $students = Student::with('program')->get();   // already limited to the coordinator's college
        if ($students->isEmpty()) {
            return [];
        }
        $ids = $students->pluck('id');
        $total = $students->count();

        $funnel = [
            ['All interns', $total, self::url('students.index')],
            ['Placed', $students->whereNotNull('company_id')->count(), self::url('placements.index')],
            ['Requirements cleared', 0, self::url('requirements.index')],
            ['Hours complete', 0, self::url('completion.index')],
            ['Evaluated', 0, self::url('evaluations.index')],
        ];
        // Each stage counts only students who also passed the stages before it
        $left = $students->whereNotNull('company_id')->filter(fn ($s) => $s->completed_at || Clearance::check($s)['requirements']['ok']);
        $funnel[2][1] = $left->count();
        $left = $left->filter(fn ($s) => $s->required_hours > 0 && $s->rendered_hours >= $s->required_hours);
        $funnel[3][1] = $left->count();
        $evaluated = Evaluation::whereIn('student_id', $left->pluck('id'))->where('status', '!=', 'pending')->distinct()->pluck('student_id');
        $funnel[4][1] = $evaluated->count();

        $finish = RiskSnapshot::whereIn('student_id', $students->whereNull('completed_at')->pluck('id'))->orderByDesc('snapshot_date')->get()->unique('student_id');
        $weeks = collect(range(0, 7))->map(function ($i) use ($finish) {
            $from = now()->addWeeks($i)->startOfWeek();
            $to = $from->copy()->endOfWeek();

            return [$from->format('M j'), [$finish->filter(fn ($x) => $x->projected_finish && Carbon::parse($x->projected_finish)->betweenIncluded($from, $to))->count()]];
        });

        $tile = fn ($label, $n, $route) => [$label, [[$label, $n, self::INFO, self::url($route)]]];

        return [
            self::chart('split', 'Placement funnel', 'How many interns reach each stage', [
                'span' => 2, 'max' => $total,
                'rows' => array_map(fn ($f) => [$f[0], [[$f[0], $f[1], self::INFO, $f[2]]]], $funnel),
            ]),
            self::chart('split', 'Pending work', 'Waiting for a decision', ['rows' => [
                $tile('Applications', Application::whereIn('student_id', $ids)->where('status', 'pending')->count(), 'placements.index'),
                $tile('Requirements', RequirementSubmission::whereIn('student_id', $ids)->where('status', 'submitted')->count(), 'requirements.index'),
                $tile('Evaluations', Evaluation::awaitingReview()->whereIn('student_id', $ids)->count(), 'evaluations.index'),
            ]]),
            self::chart('split', 'Risk by program', 'Click a colour to open those students', [
                'span' => 2,
                'rows' => $students->groupBy(fn ($s) => $s->program?->code ?? 'No program')
                    ->map(fn ($g, $code) => [$code, self::riskSegments($g, $g->first()->program_id ? ['program' => $g->first()->program_id] : [], 'students.index')])->values()->all(),
            ]),
            self::chart('columns', 'Projected finishes', 'Students forecast to finish in each of the next 8 weeks', [
                'keys' => [['Students', self::INFO]], 'rows' => $weeks->all(),
            ]),
        ];
    }

    private static function administrator(): array
    {
        $students = Student::with('program')->get();
        $pct = fn ($n, $of) => $of ? (int) round($n / $of * 100) : 0;

        // One line per college: the average OJT progress (hours rendered / hours required) of its placed interns at the end of each of the last 8 weeks
        $logs = AttendanceLog::where('is_flagged', false)->where('log_date', '<=', today()->toDateString())->get(['student_id', 'log_date', 'hours'])
            ->map(fn ($l) => [$l->student_id, Carbon::parse($l->log_date)->toDateString(), (float) $l->hours])
            ->groupBy(fn ($l) => $l[0]);
        $weekStarts = collect(range(7, 0))->map(fn ($i) => now()->subWeeks($i)->startOfWeek());
        $weekEnds   = $weekStarts->map(fn ($d) => $d->copy()->endOfWeek()->min(now())->toDateString());
        $palette    = ['#2563eb', '#10b981', '#f59e0b', '#f43f5e', '#8b5cf6', '#06b6d4', '#ec4899', '#84cc16', '#f97316', '#64748b'];

        $trend = College::orderBy('name')->get()->map(function ($c) use ($students, $logs, $weekEnds) {
            $group = $students->filter(fn ($s) => $s->program?->college_id === $c->id && $s->required_hours > 0 && ($s->company_id || $s->completed_at));
            if ($group->isEmpty()) {
                return null;
            }
            $values = $weekEnds->map(function ($end) use ($group, $logs) {
                $sum = $group->sum(function ($s) use ($logs, $end) {
                    $done = collect($logs->get($s->id, []))->filter(fn ($l) => $l[1] <= $end)->sum(fn ($l) => $l[2]);

                    return min(1, $done / $s->required_hours);
                });

                return round($sum / $group->count() * 100, 1);
            })->all();

            return [$c->code, $values];
        })->filter()->values()
            ->sortByDesc(fn ($row) => end($row[1]))->values()   // best-progressing college first, so the legend reads as a ranking
            ->map(fn ($row, $i) => [$row[0], $palette[$i % count($palette)], $row[1]])->all();

        $starts = Placement::whereNotNull('start_date')->get(['student_id', 'start_date']);
        $months = collect(range(5, 0))->map(function ($i) use ($students, $starts) {
            $m = now()->startOfMonth()->subMonths($i);
            $in = fn ($d) => $d && Carbon::parse($d)->isSameMonth($m);

            return [$m->format('M'), [
                $students->filter(fn ($s) => $in($s->created_at))->count(),
                $starts->filter(fn ($p) => $in($p->start_date))->unique('student_id')->count(),
                $students->filter(fn ($s) => $in($s->completed_at))->count(),
            ]];
        });

        $ratings = CompanyRating::selectRaw('company_id, AVG(score) as score')->groupBy('company_id')->pluck('score', 'company_id');
        $capacity = Company::where('is_active', true)->withCount('students')->orderByDesc('students_count')->limit(10)->get()->map(function ($c) use ($ratings) {
            $url = self::url('companies.index');
            $rating = isset($ratings[$c->id]) ? ' · ' . number_format($ratings[$c->id], 1) . '★' : '';

            return [$c->name . $rating, [
                ['Filled', $c->students_count, self::INFO, $url],
                ['Open', max(0, (int) $c->capacity - $c->students_count), self::MUTED, $url],
            ]];
        });

        $since = today()->subDays(13);
        $byDay = fn ($q) => $q->where('created_at', '>=', $since)->get(['created_at'])->countBy(fn ($r) => Carbon::parse($r->created_at)->toDateString());
        $signups = $byDay(User::query());
        $logins = $byDay(AuditLog::where('event', 'login'));
        $activity = collect(range(13, 0))->map(function ($i) use ($signups, $logins) {
            $d = today()->subDays($i);

            return [$d->format('j'), [$signups->get($d->toDateString(), 0), $logins->get($d->toDateString(), 0)]];
        });

        return [
            self::chart('trend', 'College progress', 'Average OJT hours completed by each college\'s placed interns, week by week', [
                'span' => 2, 'unit' => '%', 'labels' => $weekStarts->map(fn ($d) => $d->format('M j'))->all(), 'series' => $trend,
            ]),
            self::chart('split', 'Company capacity', 'Busiest 10 companies, with average rating', ['rows' => $capacity->all()]),
            self::chart('columns', 'Students by month', 'Last 6 months', [
                'half' => true, 'keys' => [['Registered', self::MUTED], ['Placed', self::INFO], ['Completed', self::GOOD]], 'rows' => $months->all(),
            ]),
            self::chart('columns', 'System activity', 'Sign-ups and sign-ins, last 14 days', [
                'half' => true, 'keys' => [['Sign-ups', self::WARN], ['Sign-ins', self::INFO]], 'rows' => $activity->all(),
            ]),
        ];
    }

    private static function chart(string $type, string $title, string $hint, array $data): array
    {
        return compact('type', 'title', 'hint') + $data + ['span' => 1, 'rows' => []];
    }

    private static function url(string $route, array $params = []): ?string
    {
        return Route::has($route) ? route($route, $params) : null;
    }
}

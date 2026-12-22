<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLog;
use App\Models\Setting;
use App\Models\WeeklyTask;

class AccomplishmentController extends Controller
{
    use ResolvesStudent;

    public function index()
    {
        $student = $this->student()->load('company');
        $user    = auth()->user();

        $tasks = $student->weeklyTasks()->with(['entries', 'assigner'])
            ->where('status', 'approved')->orderBy('week_no')->get();

        $logs = AttendanceLog::where('student_id', $student->id)->get()->keyBy(fn ($l) => $l->log_date?->toDateString());

        $weeks = $tasks->map(function (WeeklyTask $w) use ($logs) {
            if ($w->entries->isNotEmpty()) {
                $days = $w->entries->map(fn ($e) => [
                    'date' => $e->entry_date->format('m/d/Y'), 'text' => $e->body, 'hours' => (float) $e->hours,
                ])->values()->all();
            } else {
                // No daily notes were written: fall back to the verified attendance of that week
                $days = [];
                for ($i = 0; $i < 5; $i++) {
                    $d   = $w->starts_on->copy()->addDays($i);
                    $log = $logs->get($d->toDateString());
                    if (! $log) {
                        continue;
                    }
                    $days[] = [
                        'date' => $d->format('m/d/Y'), 'text' => $w->title, 'hours' => (float) ($log->hours ?? 8),
                    ];
                }
            }

            return [
                'month'      => $w->starts_on->format('Y-m'),
                'label'      => $w->starts_on->format('F Y'),
                'short'      => strtoupper($w->starts_on->format('M')),
                'year'       => $w->starts_on->format('Y'),
                'no'         => $w->week_no,
                'range'      => $w->starts_on->format('M j') . ' – ' . $w->starts_on->copy()->addDays(4)->format('j'),
                'approvedOn' => $w->approved_at?->format('M j, Y') ?? '',
                'days'       => $days,
            ];
        });

        $periods = $weeks->groupBy('month')->map(fn ($g, $k) => [
            'key'   => $k,
            'label' => $g[0]['label'],
            'short' => $g[0]['short'],
            'year'  => $g[0]['year'],
            'weeks' => $g->map(fn ($w) => collect($w)->only(['no', 'range', 'approvedOn', 'days'])->all())->values()->all(),
        ])->values()->all();

        $intern = [
            'name'       => $user->fullName ?? trim($student->first_name . ' ' . $student->last_name),
            'company'    => $student->company?->name ?? '',
            'department' => $user->department ?: '',
            'supervisor' => $tasks->first()?->assigner?->fullName ?? '',
        ];

        $totalHours = $student->required_hours ?: 486;

        // Report letterhead: the university logo and name come from the administrator, the college's from its coordinator
        $college = $student->program?->college;
        $head = [
            'school'    => strtoupper((string) Setting::get('institution', 'University of Northwestern Mindanao')),
            'college'   => strtoupper((string) ($college?->name ?? $student->program?->department ?? '')),
            'logoLeft'  => Setting::get('school_logo_path') ? route('branding.school-logo') . '?v=' . md5(Setting::get('school_logo_path')) : null,
            'logoRight' => $college?->logo_path ? route('branding.college-logo', $college) . '?v=' . md5($college->logo_path) : null,
        ];

        return view('students.accomplishment.index', compact('intern', 'periods', 'totalHours', 'head'));
    }
}

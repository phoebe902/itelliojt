<?php

namespace App\Http\Controllers;

use App\Enums\RiskLevel;
use App\Models\Placement;
use App\Models\Requirement;
use App\Models\RequirementSubmission;
use App\Models\Student;
use App\Support\RequirementSchedule;
use Illuminate\Http\Request;

class FacultyController extends Controller
{
    public function index(Request $request)
    {
        $from = today()->subDays(13)->toDateString();

        $students = Student::with('company')
            ->where('faculty_id', $request->user()->id)
            ->withCount([
                'attendanceLogs as recent_logs' => fn ($q) => $q->where('log_date', '>=', $from),
                'notes as open_flags'           => fn ($q) => $q->where('is_flagged', true)->whereNull('resolved_at'),
            ])
            ->withMax('attendanceLogs as last_log', 'log_date')
            ->orderBy('last_name')->orderBy('first_name')
            ->get();

        // Overdue DTRs / weekly reports per student
        $ids       = $students->pluck('id');
        $starts    = Placement::active()->whereIn('student_id', $ids)->pluck('start_date', 'student_id');
        $recurringAll = Requirement::with('programs:id')->where('recurrence', '!=', 'none')->get();
        $subs      = RequirementSubmission::whereIn('student_id', $ids)
            ->whereIn('requirement_id', $recurringAll->pluck('id'))->get()->groupBy('student_id');

        $students->each(function (Student $s) use ($starts, $recurringAll, $subs) {
            $mine      = $subs->get($s->id, collect());
            $recurring = $recurringAll->filter(fn ($r) => $r->appliesTo($s));

            $s->overdue = $recurring->sum(fn ($req) => count(RequirementSchedule::missing(
                $req,
                $starts[$s->id] ?? null,
                $mine->where('requirement_id', $req->id)->pluck('period'),
            )));

            $s->attendance_rate = min(100, (int) round($s->recent_logs / 10 * 100));
        });

        // Filters the dashboard links to; the summary strip above always counts everyone assigned
        $risk  = (string) $request->query('risk');
        $level = RiskLevel::tryFrom($risk);
        $shown = $students
            ->when($level, fn ($c) => $c->filter(fn ($s) => $s->risk_level === $level))
            ->when($risk === 'follow', fn ($c) => $c->filter(fn ($s) => $s->risk_level !== RiskLevel::OnTrack))
            ->when($request->boolean('flagged'), fn ($c) => $c->filter(fn ($s) => $s->open_flags > 0))
            ->when($request->boolean('unplaced'), fn ($c) => $c->filter(fn ($s) => ! $s->company_id))
            ->values();

        return view('faculty.students.index', [
            'students' => $shown,
            'filtered' => $shown->count() !== $students->count() || $request->hasAny(['risk', 'flagged', 'unplaced']),
            'stats'    => [
                'assigned' => $students->count(),
                'high'     => $students->filter(fn ($s) => $s->risk_level->value === 'high')->count(),
                'overdue'  => $students->sum('overdue'),
                'flags'    => $students->sum('open_flags'),
            ],
        ]);
    }
}
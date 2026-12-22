<?php

namespace App\Http\Controllers\Coordinator;

use App\Enums\RiskLevel;
use App\Http\Controllers\Controller;
use App\Models\ActionPlan;
use App\Models\RiskSnapshot;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MonitoringController extends Controller
{
    private const WINDOW_DAYS = 14;
    private const WINDOW_WEEKDAYS = 10;

    public function index(Request $request)
    {
        $risk = RiskLevel::tryFrom((string) $request->query('risk'));
        $from = today()->subDays(self::WINDOW_DAYS - 1)->toDateString();

        $students = Student::with('company')
            ->whereNotNull('company_id')
            ->when($risk, fn ($q) => $q->where('risk_level', $risk->value))
            ->withCount([
                'attendanceLogs as recent_logs'     => fn ($q) => $q->where('log_date', '>=', $from),
                'attendanceLogs as unverified_logs' => fn ($q) => $q->whereNull('verified_at'),
            ])
            ->withMax('attendanceLogs as last_log', 'log_date')
            ->orderBy('last_name')->orderBy('first_name')
            ->paginate(12)
            ->withQueryString();

        // Why each student is flagged, whether it is getting better, and whether a plan is under way
        $ids    = $students->getCollection()->pluck('id');
        $now    = RiskSnapshot::latestFor($ids);
        $before = RiskSnapshot::weekAgoFor($ids);
        $plans  = ActionPlan::open()->whereIn('student_id', $ids)->pluck('status', 'student_id');

        $students->getCollection()->transform(function (Student $s) use ($now, $before, $plans) {
            $s->attendance_rate = min(100, (int) round($s->recent_logs / self::WINDOW_WEEKDAYS * 100));
            $s->snapshot    = $now->get($s->id);
            $s->trend       = RiskSnapshot::trend($now->get($s->id), $before->get($s->id));
            $s->plan_status = $plans->get($s->id);

            return $s;
        });

        $onDuty = Student::whereNotNull('company_id');

        // Students who most need a follow-up: high risk first, then medium
        $interventions = (clone $onDuty)->whereIn('risk_level', ['high', 'medium'])
            ->withMax('attendanceLogs as last_log', 'log_date')
            ->orderByRaw("case risk_level when 'high' then 0 else 1 end")
            ->orderBy('last_name')
            ->limit(5)->get()
            ->map(function (Student $s) {
                $silent = ! $s->last_log || \Illuminate\Support\Carbon::parse($s->last_log)->lt(today()->subDays(7));
                $top    = RiskSnapshot::latestFor([$s->id])->get($s->id)?->reasons[0] ?? null;   // the biggest reason, in words

                return [
                    'student' => $s,
                    'reason'  => $top['detail'] ?? ($silent ? 'No attendance log in 7 days' : 'Marked ' . strtolower($s->risk_level->label())),
                ];
            });

        return view('coordinator.monitoring.index', [
            'interventions' => $interventions,
            'interventionCount' => (clone $onDuty)->whereIn('risk_level', ['high', 'medium'])->count(),
            'weekHours' => (float) \App\Models\AttendanceLog::whereBetween('log_date', [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()])->sum('hours'),
            'lastWeekHours' => (float) \App\Models\AttendanceLog::whereBetween('log_date', [now()->subWeek()->startOfWeek()->toDateString(), now()->subWeek()->endOfWeek()->toDateString()])->sum('hours'),
            'students' => $students,
            'risk'     => $risk,
            'counts'   => Student::whereNotNull('company_id')->selectRaw('risk_level, count(*) as total')->groupBy('risk_level')->pluck('total', 'risk_level'),
            'unverified' => \App\Models\AttendanceLog::whereNull('verified_at')->count(),
            'inactive'   => Student::whereNotNull('company_id')
                ->whereDoesntHave('attendanceLogs', fn ($q) => $q->where('log_date', '>=', today()->subDays(7)))
                ->count(),
        ]);
    }

    public function updateRisk(Request $request, Student $student)
    {
        $data = $request->validate(['risk_level' => ['required', Rule::enum(RiskLevel::class)]]);

        $student->update($data);

        // A level set by hand holds for a week; after that the nightly forecast takes over again
        if (\Illuminate\Support\Facades\Schema::hasColumn('students', 'risk_override_level')) $student->forceFill([
            'risk_override_level' => $data['risk_level'], 'risk_override_until' => today()->addDays(7)->toDateString(),
            'risk_override_by'    => $request->user()->id,
        ])->save();

        return back()->with('status', "{$student->full_name} is now marked " . strtolower($student->risk_level->label()) . ' for the next 7 days, then the forecast takes over again.');
    }
}
<?php

namespace App\Http\Controllers;

use App\Enums\EvaluationStatus;
use App\Enums\RiskLevel;
use App\Enums\UserRole;
use App\Models\ActionPlan;
use App\Models\Application;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\College;
use App\Models\Company;
use App\Models\Evaluation;
use App\Models\ForecastSnapshot;
use App\Models\MonitoringReport;
use App\Models\ProgressNote;
use App\Models\Program;
use App\Models\Requirement;
use App\Models\RequirementSubmission;
use App\Models\RestDayRequest;
use App\Models\ScheduleEvent;
use App\Models\Scopes\CollegeScope;
use App\Models\Student;
use App\Models\TaskRescheduleRequest;
use App\Models\User;
use App\Models\WeeklyTask;
use App\Support\Backup;
use App\Support\Clearance;
use App\Support\ProgressForecast;
use App\Support\WorkCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

/**
 * One overview page, one layout for every role:
 *   greeting, KPI row, "needs your attention" beside one visual, then the role's overview.
 *
 * Every number and row is built here from the database and links to the page that does the work.
 * Coordinators only ever see their own college (CollegeScope applies to every Student query).
 *
 * Shape of $ui: subtitle, stats[], attention[], side{}, blocks[], and for interns also action{} and company{}.
 * A block is one of: list, table, bars, ring, timeline (see dashboard/_block.blade.php).
 */
class DashboardController extends Controller
{
    /** Hours a full-time intern is expected to render in a week */
    private const WEEKLY_HOURS = 40;

    /** Days without a monitoring report before a faculty member is reminded */
    private const REPORT_DAYS = 14;

    /** Days without any attendance log before an intern counts as silent */
    private const SILENT_DAYS = 7;

    public function index(Request $request)
    {
        $user = $request->user();
        $role = $user->role instanceof UserRole ? $user->role : UserRole::from($user->role);
        $hour = now()->hour;

        $ui = match ($role) {
            UserRole::Administrator     => $this->administrator(),
            UserRole::Coordinator       => $this->coordinator($user),
            UserRole::FacultySupervisor => $this->faculty($user),
            UserRole::CompanySupervisor => $this->companySupervisor($user),
            UserRole::Student           => $this->student($user),
        };

        return view('dashboard', [
            'role'     => $role,
            'ui'       => $this->shape($ui),
            'charts'   => \App\Support\DashboardCharts::for($role, $user),
            'name'     => $user->first_name ?: ($user->username ?? 'there'),
            'greeting' => $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening'),
            'college'  => $this->collegeName(),
        ]);
    }

    /**
     * Whatever a role's builder returns, the page always gets the same shape: lists are arrays, never null,
     * so a missing key can never break the view.
     */
    private function shape(array $ui): array
    {
        $ui += ['subtitle' => '', 'stats' => [], 'attention' => [], 'side' => null, 'blocks' => []];

        $block = function ($b) {
            if (! is_array($b)) {
                return null;
            }

            $b += ['type' => 'list', 'title' => '', 'empty' => ''];
            $b['rows']    = array_values((array) ($b['rows'] ?? []));
            $b['columns'] = array_values((array) ($b['columns'] ?? []));
            $b['items']   = array_values((array) ($b['items'] ?? []));

            return $b;
        };

        $ui['stats']     = array_values((array) $ui['stats']);
        $ui['attention'] = array_values((array) $ui['attention']);
        $ui['side']      = $block($ui['side']);
        $ui['blocks']    = array_values(array_filter(array_map($block, (array) $ui['blocks'])));

        return $ui;
    }

    // ------------------------------------------------------------------ roles

    private function administrator(): array
    {
        $pending = User::where('status', 'pending')->count();

        $active      = User::where('status', 'active')->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');
        $activeTotal = (int) $active->sum();
        $activeInterns = (int) ($active[UserRole::Student->value] ?? 0);

        // partner companies that can still take interns
        $open      = Company::where('is_active', true)->withCount('students')->get()
            ->filter(fn (Company $c) => (int) $c->capacity > $c->students_count);
        $openSlots = (int) $open->sum(fn (Company $c) => (int) $c->capacity - $c->students_count);

        $unhosted = Student::whereNull('company_id')->whereNull('completed_at')->count();

        $noCollege  = User::where('role', UserRole::Coordinator->value)->where('status', 'active')->whereNull('college_id')->count();
        $noCoord    = College::where('is_active', true)
            ->whereDoesntHave('coordinators', fn ($q) => $q->where('status', 'active'))->count();
        // companies that host interns but that no active faculty supervisor follows
        $noFaculty  = \App\Models\Company::whereHas('students')
            ->whereDoesntHave('faculty', fn ($q) => $q->where('users.status', 'active'))->count();
        $deletions  = AuditLog::where('event', 'delete')->where('created_at', '>=', now()->subDays(7))->count();
        $failedLogins = AuditLog::where('event', 'security')->where('action', 'login.failed')->where('created_at', '>=', now()->subDays(7))->count();

        $lastBackup    = collect(Backup::list())->first()['at'] ?? null;
        $backupStale   = ! $lastBackup || $lastBackup->lt(now()->subDays(2));
        $lastForecast  = ForecastSnapshot::query()->max('calculated_at');
        $forecastStale = ! $lastForecast || Carbon::parse($lastForecast)->lt(now()->subDays(2));

        // one row per college: interns, placed %, at risk
        $perCollege = Student::query()
            ->join('programs', 'programs.id', '=', 'students.program_id')
            ->selectRaw("programs.college_id as college_id, count(*) as interns, "
                . "SUM(CASE WHEN students.company_id IS NOT NULL THEN 1 ELSE 0 END) as placed, "
                . "SUM(CASE WHEN students.risk_level IN ('medium', 'high') THEN 1 ELSE 0 END) as at_risk")
            ->groupBy('programs.college_id')->get()->keyBy('college_id');

        return [
            'subtitle' => "Here's the state of the OJT system today.",
            'stats' => [
                $this->stat('Pending approvals', $pending, 'alert', $pending ? 'Needs review' : 'All approved', good: $pending === 0, href: $this->url('admin.users.index', ['status' => 'pending'])),
                $this->stat('Active users', $activeTotal, 'users', "{$activeInterns} interns · " . ($activeTotal - $activeInterns) . ' staff', href: $this->url('admin.users.index', ['status' => 'active'])),
                $this->stat('Companies with open slots', $open->count(), 'building', $openSlots . ' open ' . str('slot')->plural($openSlots), href: $this->url('companies.index')),
                $this->stat('Interns without a company', $unhosted, 'document', $unhosted ? 'Not placed yet' : 'Everyone is placed', good: $unhosted === 0, href: $this->url('students.index', ['company' => 'none'])),
            ],
            'attention' => $this->keep([
                $this->todo('Approve new accounts', 'Users waiting for approval', $pending, 'admin.users.index', ['status' => 'pending']),
                $this->todo('Review recent deletions', 'Records deleted in the last 7 days. Check they were intended.', $deletions, 'admin.audit.index', ['event' => 'delete'], tone: 'warn'),
                $this->todo('Back up the data', $lastBackup ? 'Last backup ' . $lastBackup->diffForHumans() : 'No backup has been made yet', $backupStale ? 1 : 0, 'admin.backups.index', tone: 'bad'),
                $this->todo('Assign coordinators to a college', 'They can still see every college', $noCollege, 'admin.colleges.index'),
                $this->todo('Colleges without a coordinator', 'Nobody is running placement there', $noCoord, 'admin.colleges.index'),
                $this->todo('Companies without a faculty supervisor', 'Their interns have nobody following them', $noFaculty, 'companies.index'),
                $this->todo('Review failed sign-ins', 'In the last 7 days', $failedLogins, 'admin.audit.index', ['event' => 'security'], tone: 'warn'),
                $this->todo('Run the risk forecast', $lastForecast ? 'Last run ' . Carbon::parse($lastForecast)->diffForHumans() . '. Check the scheduler.' : 'It has never run', $forecastStale ? 1 : 0, 'admin.settings.edit'),
            ]),
            'side' => [
                'type' => 'list', 'title' => 'Waiting for approval', 'hint' => 'Newest sign-ups first',
                'more' => ['Open users', $this->url('admin.users.index', ['status' => 'pending'])],
                'empty' => 'No accounts are waiting.',
                'rows' => User::where('status', 'pending')->latest()->limit(5)->get()->map(fn (User $u) => [
                    'title' => $u->full_name, 'sub' => $u->email,
                    'badge' => ['text' => $u->role instanceof UserRole ? $u->role->label() : (string) $u->role, 'tone' => 'neutral'],
                    'right' => $u->created_at?->diffForHumans(), 'href' => $this->url('admin.users.index', ['status' => 'pending']),
                ])->all(),
            ],
            'blocks' => [
                [
                    'type' => 'table', 'span' => 3, 'title' => 'Colleges', 'hint' => 'The whole program on one table',
                    'more' => ['Manage colleges', $this->url('admin.colleges.index')],
                    'empty' => 'No colleges yet.',
                    'columns' => ['College', 'Interns', 'Placed', 'At risk', 'Required hours'],
                    'rows' => College::orderBy('name')->get()->map(function (College $c) use ($perCollege) {
                        $row    = $perCollege->get($c->id);
                        $interns = (int) ($row->interns ?? 0);
                        $placed  = (int) ($row->placed ?? 0);
                        $atRisk  = (int) ($row->at_risk ?? 0);
                        $pct     = $interns ? (int) round($placed / $interns * 100) : 0;

                        return [
                            'href'  => $this->url('students.index', ['college' => $c->id]),
                            'cells' => [
                                ['text' => $c->code, 'sub' => $c->name],
                                ['text' => (string) $interns],
                                ['text' => $pct . '%', 'sub' => "{$placed} of {$interns}", 'bar' => $pct, 'tone' => $this->tone($pct)],
                                ['text' => (string) $atRisk, 'badge' => $atRisk ? ['text' => $atRisk . ' at risk', 'tone' => 'warn'] : null],
                                ['text' => $c->required_hours . ' h'],
                            ],
                        ];
                    })->all(),
                ],
            ],
        ];
    }

    private function coordinator(User $user): array
    {
        $total    = Student::count();
        $placed   = Student::whereNotNull('company_id')->count();
        $unplaced = max(0, $total - $placed);
        $risk     = $this->riskCounts(Student::query());
        $atRisk   = $risk['medium'] + $risk['high'];

        $toReview = RequirementSubmission::where('status', 'submitted')->count();
        $oldest   = RequirementSubmission::where('status', 'submitted')->min('submitted_at');
        $evalsWait = Evaluation::awaitingReview()->count();
        $plansWait = ActionPlan::where('status', 'pending')->count();

        // placed interns with no attendance log for a week (a placement that just started gets a grace period)
        $silent = Student::whereNotNull('company_id')->whereNull('completed_at')
            ->whereDoesntHave('attendanceLogs', fn ($q) => $q->where('log_date', '>=', today()->subDays(self::SILENT_DAYS)->toDateString()))
            ->whereDoesntHave('placements', fn ($q) => $q->where('status', 'active')->where('start_date', '>', today()->subDays(self::SILENT_DAYS)->toDateString()))
            ->count();

        // students who have rendered all their hours: is everything else cleared too?
        $ready = Student::whereNull('completed_at')->whereColumn('rendered_hours', '>=', 'required_hours')->where('required_hours', '>', 0)
            ->get()->filter(fn (Student $s) => Clearance::check($s)['ready'])->count();

        $phases = $this->phaseCompletion(Student::query());
        $funnel = [[
            'label' => 'Placed with a company', 'sub' => 'Interns', 'pct' => $total ? (int) round($placed / $total * 100) : 0,
            'value' => "{$placed} of {$total}", 'href' => $this->url('placements.index'),
        ]];
        foreach (Requirement::PHASES as $key => $label) {
            ['approved' => $approved, 'pairs' => $pairs] = $phases[$key];
            $funnel[] = [
                'label' => $label, 'sub' => 'Required documents approved', 'pct' => $pairs ? (int) round($approved / $pairs * 100) : 0,
                'value' => "{$approved} of {$pairs}", 'href' => $this->url('requirements.index'),
            ];
        }
        $funnel = array_map(fn ($r) => $r + ['tone' => $this->tone($r['pct'])], $funnel);

        return [
            'subtitle' => $this->collegeName()
                ? "Here's what's happening in the {$this->collegeName()} today."
                : "Here's what's happening with your OJT program today.",
            'stats' => [
                $this->stat('Interns placed', "{$placed} / {$total}", 'building', $unplaced ? "{$unplaced} unplaced" : 'Everyone is placed', good: $unplaced === 0, href: $this->url('placements.index')),
                $this->stat('Documents to validate', $toReview, 'document', $toReview && $oldest ? 'Oldest waiting ' . $this->span($oldest) : 'Nothing waiting', good: $toReview === 0, href: $this->url('requirements.index')),
                $this->stat('At risk', $atRisk, 'alert', $risk['high'] . ' high risk', good: $risk['high'] === 0, href: $this->url('students.index', ['risk' => $risk['high'] ? 'high' : 'medium'])),
                $this->stat('Evaluations to review', $evalsWait, 'check', $evalsWait ? 'From company supervisors' : 'All reviewed', good: $evalsWait === 0, href: $this->url('evaluations.index')),
            ],
            'attention' => $this->keep([
                $this->todo('Review requirement submissions', $toReview && $oldest ? 'Oldest has waited ' . $this->span($oldest) : 'Documents waiting for a decision', $toReview, 'requirements.index', tone: 'warn'),
                $this->todo('Evaluations to review', 'Submitted by company supervisors', $evalsWait, 'evaluations.index'),
                $this->todo('Place unplaced students', 'Interns without a company', $unplaced, 'placements.index'),
                $this->todo('Action plans to decide', 'Proposed for at-risk students', $plansWait, 'plans.index'),
                $this->todo('Interns not logging attendance', 'Placed, but nothing logged in ' . self::SILENT_DAYS . ' days', $silent, 'students.index', ['inactive' => 1], tone: 'warn'),
                $this->todo('Follow up high-risk students', 'May not finish on time', $risk['high'], 'students.index', ['risk' => 'high'], tone: 'bad'),
                $this->todo('Ready to be marked completed', 'Hours, requirements and evaluation all done', $ready, 'completion.index', tone: 'good'),
            ]),
            'side' => [
                'type' => 'bars', 'title' => 'Placement and requirements', 'hint' => 'Where interns stand in each phase',
                'more' => null, 'empty' => 'No interns yet.', 'rows' => $total ? $funnel : [],
            ],
            'blocks' => [
                [
                    'type' => 'list', 'span' => 2, 'title' => 'Who needs help first', 'hint' => 'High risk first', 'more' => ['All students', $this->url('students.index', ['risk' => 'high'])],
                    'empty' => 'No student is at risk.',
                    'rows' => $this->atRiskRows(Student::query()),
                ],
                [
                    'type' => 'list', 'title' => 'Upcoming schedule', 'hint' => 'Next visits and evaluations', 'more' => ['Open schedule', $this->url('schedule.index')],
                    'empty' => 'Nothing is scheduled.',
                    'rows' => $this->eventRows(ScheduleEvent::with('student')),
                ],
            ],
        ];
    }

    private function faculty(User $user): array
    {
        $mine  = fn () => Student::where('faculty_id', $user->id);
        $ids   = $mine()->pluck('id');
        $risk  = $this->riskCounts($mine());
        $total = array_sum($risk);
        $follow = $risk['medium'] + $risk['high'];
        $avg   = (float) $mine()->selectRaw('AVG(rendered_hours / NULLIF(required_hours, 0)) * 100 as pct')->value('pct');

        // placed interns nobody has reported on recently
        $reported = MonitoringReport::whereIn('student_id', $ids)
            ->where('visit_date', '>=', today()->subDays(self::REPORT_DAYS)->toDateString())->pluck('student_id');
        $noReport = $mine()->whereNotNull('company_id')->whereNull('completed_at')->whereNotIn('id', $reported)->count();

        $flags     = ProgressNote::whereIn('student_id', $ids)->where('is_flagged', true)->whereNull('resolved_at')->count();
        $evalsIn   = Evaluation::awaitingReview()->whereIn('student_id', $ids)->count();
        $plans     = ActionPlan::whereIn('student_id', $ids)->where('status', 'pending')->count();
        $unplaced  = $mine()->whereNull('company_id')->whereNull('completed_at')->count();

        $rows = $mine()->with('company')->withMax('attendanceLogs as last_log', 'log_date')
            ->orderByRaw("CASE risk_level WHEN 'high' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END")
            ->orderBy('last_name')->limit(10)->get();

        return [
            'subtitle' => "Here's how your assigned interns are doing.",
            'stats' => [
                $this->stat('Assigned interns', $total, 'users', "{$risk['on_track']} on track", href: $this->url('faculty.students.index')),
                $this->stat('Needs follow-up', $follow, 'alert', $risk['high'] . ' high risk', good: $follow === 0, href: $this->url('faculty.students.index', ['risk' => 'follow'])),
                $this->stat('Average progress', round($avg) . '%', 'clock', 'Hours rendered vs. required'),
                $this->stat('No report in ' . self::REPORT_DAYS . ' days', $noReport, 'document', $noReport ? 'Due for a visit' : 'All reported', good: $noReport === 0, href: $this->url('monitoring-reports.index')),
            ],
            'attention' => $this->keep([
                $this->todo('Follow up high-risk interns', 'May not finish on time', $risk['high'], 'faculty.students.index', ['risk' => 'high'], tone: 'bad'),
                $this->todo('Open flags', 'Notes you or others raised and nobody resolved', $flags, 'faculty.students.index', ['flagged' => 1], tone: 'warn'),
                $this->todo('Write a monitoring report', 'Placed interns with none in ' . self::REPORT_DAYS . ' days', $noReport, 'monitoring-reports.index', tone: 'warn'),
                $this->todo('Evaluations submitted', 'For your interns, waiting for review', $evalsIn, 'evaluations.index'),
                $this->todo('Action plans waiting', 'For your interns, with the coordinator', $plans, 'plans.index'),
                $this->todo('Interns without a placement', 'Not yet with a company', $unplaced, 'faculty.students.index', ['unplaced' => 1]),
            ]),
            'side' => [
                'type' => 'list', 'title' => 'Next scheduled visits', 'hint' => 'For your interns', 'more' => ['Open schedule', $this->url('schedule.index')],
                'empty' => 'Nothing is scheduled.',
                'rows' => $this->eventRows(ScheduleEvent::with('student')->whereIn('student_id', $ids)),
            ],
            'blocks' => [
                [
                    'type' => 'table', 'span' => 2, 'title' => 'Your interns', 'hint' => 'Highest risk first', 'more' => ['All interns', $this->url('faculty.students.index')],
                    'empty' => 'No interns are assigned to you yet.',
                    'columns' => ['Intern', 'Company', 'Hours', 'Last attendance', 'Risk'],
                    'rows' => $rows->map(function (Student $s) {
                        $last = $s->last_log ? Carbon::parse($s->last_log) : null;
                        $lateLog = $s->company_id && (! $last || $last->lt(today()->subDays(self::SILENT_DAYS)));

                        return [
                            'href'  => $this->url('faculty.students.show', [$s]),
                            'cells' => [
                                ['text' => $s->full_name, 'sub' => $s->student_number],
                                ['text' => $s->company?->name ?? 'Unplaced'],
                                ['text' => $s->progress . '%', 'sub' => "{$s->rendered_hours} / {$s->required_hours} h", 'bar' => $s->progress, 'tone' => $this->tone($s->progress)],
                                ['text' => $last ? $last->diffForHumans() : ($s->company_id ? 'Never' : '—'), 'tone' => $lateLog ? 'bad' : null],
                                ['text' => '', 'badge' => ['text' => $s->risk_level->label(), 'tone' => $this->riskTone($s->risk_level)]],
                            ],
                        ];
                    })->all(),
                ],
            ],
        ];
    }

    private function companySupervisor(User $user): array
    {
        $interns = $user->company_id
            ? Student::where('company_id', $user->company_id)->with('program')->orderBy('last_name')->get()
            : collect();   // not linked to a company yet: where(company_id, null) would match every unplaced student
        $ids = $interns->pluck('id');

        $todayLogs = AttendanceLog::whereIn('student_id', $ids)->whereDate('log_date', today())->get()->keyBy('student_id');
        $present   = $todayLogs->where('status', '!=', 'absent')->count();
        $workday   = WorkCalendar::isWorkday(today());
        $notIn     = $workday ? max(0, $interns->count() - $todayLogs->count()) : 0;

        $toVerify    = AttendanceLog::whereIn('student_id', $ids)->whereNull('verified_at')->where('is_flagged', false)->count();
        $proofs      = WeeklyTask::whereIn('student_id', $ids)->where('status', 'submitted')->count();
        $applicants  = $user->company_id ? Application::where('company_id', $user->company_id)->where('status', 'pending')->count() : 0;
        $corrections = AttendanceCorrection::whereIn('student_id', $ids)->where('status', 'pending')->count();
        $restWork    = RestDayRequest::whereIn('student_id', $ids)->where('status', 'pending')->count();
        $moreTime    = TaskRescheduleRequest::whereIn('student_id', $ids)->where('status', 'pending')->count();

        // An intern with no evaluation record yet is still waiting to be evaluated
        $evaluated = Evaluation::whereIn('student_id', $ids)->where('term', 'midterm')->where('status', '!=', EvaluationStatus::Pending->value)->pluck('student_id');
        $waitingEval = $interns->reject(fn (Student $s) => $evaluated->contains($s->id))->values();

        $weekHours = AttendanceLog::whereIn('student_id', $ids)
            ->whereBetween('log_date', [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()])
            ->selectRaw('student_id, SUM(hours) as total')->groupBy('student_id')->pluck('total', 'student_id');

        $statusOf = function (?AttendanceLog $log) use ($workday): string {
            if ($log) {
                return in_array($log->status, ['late', 'absent'], true) ? $log->status : 'present';
            }

            return $workday ? 'pending' : 'off';
        };
        $statusUi = [
            'present' => ['Present', 'good'], 'late' => ['Late', 'warn'], 'absent' => ['Absent', 'bad'],
            'pending' => ['Not in yet', 'neutral'], 'off' => ['No duty today', 'neutral'],
        ];

        return [
            'subtitle' => "Here's what needs your attention with your interns today.",
            'stats' => [
                $this->stat('Present today', "{$present} / {$interns->count()}", 'check', $notIn ? "{$notIn} not in yet" : ($workday ? 'Everyone is in' : 'No duty today'), good: $notIn === 0, href: $this->url('supervisor.attendance.index')),
                $this->stat('Logs to verify', $toVerify, 'clock', $toVerify ? 'Needs review' : 'All verified', good: $toVerify === 0, href: $this->url('supervisor.attendance.index')),
                $this->stat('Task proofs to review', $proofs, 'document', $proofs ? 'Weekly tasks submitted' : 'Nothing waiting', good: $proofs === 0, href: $this->url('supervisor.assigntasks.index')),
                $this->stat('Pending applications', $applicants, 'users', $applicants ? 'Students want to train with you' : 'None waiting', good: $applicants === 0, href: $this->url('supervisor.applications.index')),
            ],
            'attention' => $this->keep([
                $this->todo('Interns who have not clocked in', 'No attendance logged yet today', $notIn, 'supervisor.attendance.index', tone: 'warn'),
                $this->todo('Verify attendance', 'Logs waiting for your approval', $toVerify, 'supervisor.attendance.index'),
                $this->todo('Decide on corrections', 'Interns asking to fix a log', $corrections, 'supervisor.corrections.index'),
                $this->todo('Answer due date requests', 'Interns asking for more time', $moreTime, 'supervisor.reschedules.index'),
                $this->todo('Decide on rest-day work', 'Interns behind schedule asking to work a weekend or holiday', $restWork, 'supervisor.restdays.index'),
                $this->todo('Review submitted weeks', 'Weekly tasks waiting for your decision', $proofs, 'supervisor.assigntasks.index'),
                $this->todo('Answer applications', 'Students who want to train with you', $applicants, 'supervisor.applications.index'),
                $this->todo('Submit evaluations', 'Midterm evaluations still pending', $waitingEval->count(), 'supervisor.evaluations.index'),
            ]),
            'side' => [
                'type' => 'bars', 'title' => 'Hours this week', 'hint' => 'Against the expected ' . self::WEEKLY_HOURS . ' h per intern',
                'more' => ['Attendance', $this->url('supervisor.attendance.index')],
                'empty' => 'No interns are placed with you yet.',
                'rows' => $interns->take(8)->map(function (Student $s) use ($weekHours) {
                    $h   = (float) ($weekHours[$s->id] ?? 0);
                    $pct = (int) min(100, round($h / self::WEEKLY_HOURS * 100));

                    return [
                        'label' => $s->full_name, 'sub' => null, 'pct' => $pct, 'tone' => 'info',
                        'value' => rtrim(rtrim(number_format($h, 1), '0'), '.') . ' / ' . self::WEEKLY_HOURS . ' h',
                        'href'  => $this->url('supervisor.attendance.index'),
                    ];
                })->all(),
            ],
            'blocks' => [
                [
                    'type' => 'table', 'span' => 2, 'title' => "Today's attendance", 'hint' => 'In, out and hours for each intern', 'more' => ['Attendance', $this->url('supervisor.attendance.index')],
                    'empty' => 'No interns are placed with you yet.',
                    'columns' => ['Intern', 'Status', 'In', 'Out', 'Hours'],
                    'rows' => $interns->map(function (Student $s) use ($todayLogs, $statusOf, $statusUi) {
                        $log    = $todayLogs->get($s->id);
                        $status = $statusOf($log);
                        $out    = $log?->time_out;

                        return [
                            'href'  => $this->url('supervisor.attendance.index'),
                            'cells' => [
                                ['text' => $s->full_name, 'sub' => ($s->program?->code ?? '—') . ' · ' . $s->progress . '% done'],
                                ['text' => '', 'badge' => ['text' => $statusUi[$status][0], 'tone' => $statusUi[$status][1]]],
                                ['text' => $log?->time_in ? Carbon::parse($log->time_in)->format('g:i A') : '—'],
                                ['text' => $out ? Carbon::parse($out)->format('g:i A') : ($log?->time_in ? 'On duty' : '—')],
                                ['text' => $log && $out ? rtrim(rtrim(number_format((float) $log->hours, 1), '0'), '.') . ' h' : '—'],
                            ],
                        ];
                    })->all(),
                ],
                [
                    'type' => 'list', 'title' => 'Not yet evaluated', 'hint' => 'Midterm evaluation still pending', 'more' => ['Evaluations', $this->url('supervisor.evaluations.index')],
                    'empty' => 'Every intern has been evaluated.',
                    'rows' => $waitingEval->take(6)->map(fn (Student $s) => [
                        'title' => $s->full_name, 'sub' => ($s->program?->code ?? '—') . ' · ' . $s->rendered_hours . ' / ' . $s->required_hours . ' h',
                        'badge' => null, 'right' => $s->progress . '%', 'href' => $this->url('supervisor.evaluations.index'),
                    ])->all(),
                ],
            ],
        ];
    }

    private function student(User $user): array
    {
        $student = $user->student;

        if (! $student) {
            return [
                'subtitle' => "Your account isn't linked to a student record yet. Please contact your OJT coordinator.",
                'stats' => [
                    $this->stat('Hours rendered', '0 / 0', 'clock'),
                    $this->stat('Projected completion', '—', 'check'),
                    $this->stat('Requirements', '0 / 0', 'document'),
                    $this->stat('Attendance rate', '0%', 'check'),
                ],
                'attention' => [],
                'side'      => null,
                'blocks'    => [],
            ];
        }

        $company  = $student->company;
        $required = Requirement::forProgram($student->program_id)->with('programs')->where('is_required', true)->where('recurrence', 'none')->get();
        $subs     = RequirementSubmission::where('student_id', $student->id)->get();
        $approved = $subs->where('status', 'approved')->whereIn('requirement_id', $required->pluck('id'))->pluck('requirement_id')->unique()->count();
        $rejected = $subs->where('status', 'rejected')->count();
        $notYet   = $required->count() - $subs->whereIn('requirement_id', $required->pluck('id'))->pluck('requirement_id')->unique()->count();

        $logs30   = AttendanceLog::where('student_id', $student->id)->where('log_date', '>=', today()->subDays(30)->toDateString())->count();
        $workdays = collect(range(0, 29))->filter(fn ($d) => today()->subDays($d)->isWeekday())->count();
        $today    = AttendanceLog::where('student_id', $student->id)->whereDate('log_date', today())->first();
        $clockedIn = $today && $today->time_in && ! $today->time_out;
        $canWork  = WorkCalendar::canWork($student, today());

        $revisions = WeeklyTask::where('student_id', $student->id)->where('status', 'revision')->count();
        $toSubmit  = WeeklyTask::where('student_id', $student->id)->where('status', 'in_progress')->where('due_on', '<=', today()->addDays(3)->toDateString())->count();

        // what the supervisor answered in the last week
        $since     = now()->subDays(7);
        $answeredA = AttendanceCorrection::where('student_id', $student->id)->where('status', '!=', 'pending')->where('decided_at', '>=', $since)->count()
                   + RestDayRequest::where('student_id', $student->id)->where('status', '!=', 'pending')->where('decided_at', '>=', $since)->count();
        $answeredB = TaskRescheduleRequest::where('student_id', $student->id)->where('status', '!=', 'pending')->where('decided_at', '>=', $since)->count();

        $plan = $student->actionPlans()->whereIn('status', ['pending', 'active'])->latest('id')->first();

        $remaining = max(0, $student->required_hours - $student->rendered_hours);
        $pct       = $student->progress;

        // projected completion date from the forecast (needs a placement and some attendance)
        $finish = app(ProgressForecast::class)->forStudent($student)['projected_finish'] ?? null;

        // ---- the one big action at the top
        if (! $company) {
            $action = ['title' => 'Waiting for a placement', 'detail' => 'Your coordinator will assign you to a company. You can also apply to one.', 'button' => 'Browse companies', 'href' => $this->url('student.companies.index'), 'tone' => 'neutral'];
        } elseif ($clockedIn) {
            $action = ['title' => 'You are on duty', 'detail' => 'Clocked in at ' . Carbon::parse($today->time_in)->format('g:i A'), 'button' => 'Clock out', 'href' => $this->url('student.attendance.index'), 'tone' => 'live'];
        } elseif ($today) {
            $action = ['title' => 'Done for today', 'detail' => rtrim(rtrim(number_format((float) $today->hours, 1), '0'), '.') . ' h logged', 'button' => 'View attendance', 'href' => $this->url('student.attendance.index'), 'tone' => 'good'];
        } elseif (! $canWork) {
            $action = ['title' => 'No duty today', 'detail' => (WorkCalendar::restLabel(today()) ?? 'Rest day') . '. Attendance is closed.', 'button' => 'View attendance', 'href' => $this->url('student.attendance.index'), 'tone' => 'neutral'];
        } else {
            $action = ['title' => 'Clock in for today', 'detail' => 'No attendance logged yet today', 'button' => 'Clock in', 'href' => $this->url('student.attendance.index'), 'tone' => 'info'];
        }

        // ---- coming up: tasks, requirements and events with their dates
        $dueReqs = $required->filter(fn ($r) => $r->dueOnFor($student) && $r->dueOnFor($student)->gte(today()))->whereNotIn('id', $subs->pluck('requirement_id'))
            ->map(fn ($r) => ['title' => $r->name, 'due' => $r->dueOnFor($student), 'route' => 'student.requirements.index', 'kind' => 'Requirement']);
        $dueEvents = ScheduleEvent::where('student_id', $student->id)->where('starts_at', '>=', now())->orderBy('starts_at')->limit(5)->get()
            ->map(fn ($e) => ['title' => $e->title, 'due' => $e->starts_at, 'route' => 'student.notifications.index', 'kind' => 'Schedule']);
        $dueTasks = WeeklyTask::where('student_id', $student->id)->whereIn('status', ['in_progress', 'revision', 'upcoming'])
            ->where('due_on', '>=', today()->toDateString())->orderBy('due_on')->limit(5)->get()
            ->map(fn ($t) => ['title' => "Week {$t->week_no}: {$t->title}", 'due' => $t->due_on, 'route' => 'student.tasks.index', 'kind' => 'Task']);

        $upcoming = $dueReqs->concat($dueEvents)->concat($dueTasks)->sortBy('due')->take(6)->map(fn ($u) => [
            'title' => $u['title'], 'sub' => $u['kind'],
            'badge' => $u['due']->lte(today()->addDays(3)->endOfDay()) ? ['text' => 'Soon', 'tone' => 'bad'] : null,
            'right' => $u['due']->format('M j'), 'href' => $this->url($u['route']),
        ])->values()->all();

        // ---- milestones
        $hasEval     = Evaluation::where('student_id', $student->id)->where('status', '!=', EvaluationStatus::Pending->value)->exists();
        $approvedIds = $subs->where('status', 'approved')->pluck('requirement_id')->unique();

        // One milestone per requirement phase (before / during / after OJT); a phase nobody has to submit for is left out
        $phaseStep = function (string $phase, string $label) use ($required, $approvedIds) {
            $group = $required->where('phase', $phase);
            if ($group->isEmpty()) {
                return [];
            }
            $done = $group->pluck('id')->intersect($approvedIds)->count();

            return [['label' => $label, 'sub' => "{$done} of {$group->count()}", 'done' => $done >= $group->count()]];
        };

        $milestones = array_merge(
            [['label' => 'Placed with a company', 'sub' => $company?->name, 'done' => (bool) $company]],
            $phaseStep('before', 'Before-OJT requirements approved'),
            [
                ['label' => '25% of hours', 'sub' => null, 'done' => $pct >= 25],
                ['label' => '50% of hours', 'sub' => null, 'done' => $pct >= 50],
                ['label' => '75% of hours', 'sub' => null, 'done' => $pct >= 75],
            ],
            $phaseStep('during', 'During-OJT requirements approved'),
            [['label' => 'Required hours complete', 'sub' => "{$student->rendered_hours} of {$student->required_hours} h", 'done' => $student->required_hours > 0 && $student->rendered_hours >= $student->required_hours]],
            $phaseStep('after', 'After-OJT requirements approved'),
            [
                ['label' => 'Evaluation submitted', 'sub' => null, 'done' => $hasEval],
                ['label' => 'OJT completed', 'sub' => $student->completed_at?->format('M j, Y'), 'done' => $student->completed_at !== null],
            ],
        );
        $currentSet = false;
        foreach ($milestones as $i => $m) {
            if ($m['done']) {
                $milestones[$i]['state'] = 'done';
            } elseif (! $currentSet) {
                $milestones[$i]['state'] = 'current';
                $currentSet = true;
            } else {
                $milestones[$i]['state'] = 'todo';
            }
        }

        // ---- on track or at risk, said plainly; at-risk students get the way to their action plan
        $standing = match (true) {
            $student->isAtRisk()                                 => [
                'state' => 'at_risk', 'label' => $student->risk_level->label(),
                'detail' => 'Your hours are behind what you need to finish on time.',
                'button' => 'See action plan', 'href' => $this->url('student.plan.index'),
            ],
            $student->risk_level === \App\Enums\RiskLevel::OnTrack => [
                'state' => 'on_track', 'label' => 'On track', 'detail' => 'You are on pace to finish your hours on time. Keep it up.', 'button' => null, 'href' => null,
            ],
            default                                              => null,   // not rated yet (no placement or attendance)
        };

        return [
            'subtitle' => "Here's how your training is going.",
            'standing' => $standing,
            'action'   => $action,
            'company'  => [
                'assigned'   => (bool) $company,
                'name'       => $company?->name,
                'industry'   => $company?->industry,
                'city'       => $company?->city,
                'work_mode'  => $company?->work_mode,
                'supervisor' => $company?->supervisor_name,
            ],
            'stats' => [
                $this->stat('Hours rendered', "{$student->rendered_hours} / {$student->required_hours}", 'clock', "{$remaining} h to go", href: $this->url('student.progress.index')),
                $this->stat('Projected completion', $remaining <= 0 ? 'Done' : ($finish ? $finish->format('M j, Y') : '—'), 'check', $remaining <= 0 ? 'Hours complete' : ($finish ? 'At your current pace' : 'Needs a placement and a few logs'), href: $this->url('student.progress.index')),
                $this->stat('Requirements', "{$approved} / {$required->count()}", 'document', $rejected ? "{$rejected} sent back" : ($notYet > 0 ? "{$notYet} to submit" : 'All submitted'), good: $rejected === 0 && $notYet === 0, href: $this->url('student.requirements.index')),
                $this->stat('Attendance rate', $workdays ? min(100, round($logs30 / $workdays * 100)) . '%' : '0%', 'users', 'Last 30 days', href: $this->url('student.attendance.index')),
            ],
            'attention' => $this->keep([
                $this->todo($clockedIn ? 'Clock out when you finish' : 'Clock in for today', $clockedIn ? 'You clocked in at ' . Carbon::parse($today->time_in)->format('g:i A') : 'No attendance logged yet today', ($company && $canWork && ! $today) || $clockedIn ? 1 : 0, 'student.attendance.index', tone: 'info'),
                $this->todo('Fix weeks sent back', 'Your supervisor asked for changes', $revisions, 'student.tasks.index', tone: 'bad'),
                $this->todo('Resubmit requirements', 'The coordinator sent these back', $rejected, 'student.requirements.index', tone: 'bad'),
                $this->todo('Submit weeks due soon', 'Due within three days', $toSubmit, 'student.tasks.index'),
                $this->todo('Submit missing requirements', 'Required documents not yet uploaded', $notYet, 'student.requirements.index'),
                $this->todo('Answers to your attendance requests', 'Corrections or rest-day work, decided in the last 7 days', $answeredA, 'student.attendance.index', tone: 'good'),
                $this->todo('Answers to your due date requests', 'Decided in the last 7 days', $answeredB, 'student.tasks.index', tone: 'good'),
                $plan ? $this->todo('Your action plan', 'Status: ' . ucfirst((string) $plan->status), 1, 'student.plan.index') : null,
            ]),
            'side' => [
                'type' => 'ring', 'title' => 'My OJT progress', 'pct' => $pct, 'label' => 'of your OJT hours',
                'sub' => "{$student->rendered_hours} of {$student->required_hours} h" . ($student->risk_level ? ' · ' . $student->risk_level->label() : ''),
                'link' => ['See my forecast', $this->url('student.progress.index')],
            ],
            'blocks' => [
                [
                    'type' => 'list', 'span' => 2, 'title' => 'Coming up', 'hint' => 'Tasks, requirements and events with their dates', 'more' => ['My tasks', $this->url('student.tasks.index')],
                    'empty' => 'Nothing due soon.', 'rows' => $upcoming,
                ],
                ['type' => 'timeline', 'title' => 'Milestones', 'hint' => 'From placement to completion', 'items' => $milestones],
            ],
        ];
    }

    // ---------------------------------------------------------------- helpers

    private function url(string $route, array $params = []): ?string
    {
        return Route::has($route) ? route($route, $params) : null;
    }

    private function stat(string $label, $value, string $icon, ?string $note = null, bool $good = true, ?string $href = null): array
    {
        return compact('label', 'value', 'icon', 'note', 'good', 'href');
    }

    /** A "needs your attention" row */
    private function todo(string $label, string $detail, int $count, string $route, array $params = [], string $tone = 'info'): array
    {
        return ['label' => $label, 'detail' => $detail, 'count' => $count, 'href' => $this->url($route, $params), 'tone' => $tone];
    }

    /** Drop empty items so the list only ever shows work that exists */
    private function keep(array $items): array
    {
        return array_values(array_filter($items, fn ($t) => $t && $t['count'] > 0));
    }

    /** Bar colour for a percentage */
    private function tone(int|float $pct): string
    {
        return $pct >= 75 ? 'good' : ($pct >= 40 ? 'warn' : 'bad');
    }

    private function riskTone(?RiskLevel $level): string
    {
        return match ($level) {
            RiskLevel::High   => 'bad',
            RiskLevel::Medium => 'warn',
            default           => 'good',
        };
    }

    /** "3 days", "5 hours": a length of time with no "ago" */
    private function span($date): string
    {
        return Carbon::parse($date)->diffForHumans(['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]);
    }

    private function collegeName(): ?string
    {
        $id = CollegeScope::collegeOf();

        return $id ? College::whereKey($id)->value('name') : null;
    }

    /** @return array{on_track:int,medium:int,high:int} */
    private function riskCounts($students): array
    {
        $counts = $students->selectRaw('risk_level, count(*) as total')->groupBy('risk_level')->pluck('total', 'risk_level');

        return collect(RiskLevel::cases())->mapWithKeys(fn (RiskLevel $l) => [$l->value => (int) ($counts[$l->value] ?? 0)])->all();
    }

    /** Up to six medium/high-risk students, worst first */
    private function atRiskRows($query): array
    {
        return $query->whereIn('risk_level', ['high', 'medium'])->with(['company', 'program'])
            ->orderByRaw("CASE risk_level WHEN 'high' THEN 0 ELSE 1 END")->orderBy('last_name')->limit(6)->get()
            ->map(fn (Student $s) => [
                'title' => $s->full_name,
                'sub'   => ($s->program?->code ?? '—') . ' · ' . ($s->company?->name ?? 'Unplaced'),
                'badge' => ['text' => $s->risk_level->label(), 'tone' => $this->riskTone($s->risk_level)],
                'right' => $s->progress . '%',
                'href'  => $this->url('students.show', [$s]),
            ])->all();
    }

    private function eventRows($query): array
    {
        return $query->where('starts_at', '>=', now())->orderBy('starts_at')->limit(5)->get()->map(fn (ScheduleEvent $e) => [
            'title' => $e->title,
            'sub'   => collect([$e->type?->label(), $e->student?->full_name ?? 'Everyone'])->filter()->implode(' · '),
            'badge' => null, 'right' => $e->starts_at->format('M j, g:i A'), 'href' => $this->url('schedule.index'),
        ])->all();
    }

    /**
     * Required one-time documents approved, per phase: [phase => [approved, pairs]]
     * where a pair is one (student, requirement that applies to that student's program).
     *
     * @return array<string, array{approved:int,pairs:int}>
     */
    private function phaseCompletion($students): array
    {
        $reqs     = Requirement::with('programs:id')->where('is_required', true)->where('recurrence', 'none')->get();
        $programs = (clone $students)->pluck('program_id', 'id');   // student id => program id

        $subs = RequirementSubmission::where('status', 'approved')->whereIn('requirement_id', $reqs->pluck('id'))
            ->whereIn('student_id', $programs->keys())->get(['requirement_id', 'student_id'])->groupBy('requirement_id');

        $out = collect(array_keys(Requirement::PHASES))->mapWithKeys(fn ($p) => [$p => ['approved' => 0, 'pairs' => 0]])->all();

        foreach ($reqs as $req) {
            if (! isset($out[$req->phase])) {
                continue;
            }

            $applicable = $programs->filter(fn ($p) => $req->appliesToProgram($p ? (int) $p : null));

            $out[$req->phase]['pairs']    += $applicable->count();
            $out[$req->phase]['approved'] += $subs->get($req->id, collect())->unique('student_id')->whereIn('student_id', $applicable->keys())->count();
        }

        return $out;
    }
}

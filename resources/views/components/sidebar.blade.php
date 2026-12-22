@php
    $icons = [
        'overview'    => 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z',
        'students'    => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
        'companies'   => 'M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21',
        'analytics'   => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
        'evaluations' => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'schedule'    => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
        'sparkles'    => 'M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z',
        'programs'    => 'M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5',
        'settings'    => 'M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75',
        'document'    => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
        'eye'         => 'M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
        'clock'       => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'tasks'       => 'M11.35 3.836c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m8.9-4.414c.376.023.75.05 1.124.08 1.131.094 1.976 1.057 1.976 2.192V16.5A2.25 2.25 0 0118 18.75h-2.25m-7.5-10.5H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V18.75m-7.5-10.5h6.375c.621 0 1.125.504 1.125 1.125v9.375m-8.25-3l1.5 1.5 3-3.75',
        'pencil'      => 'M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10',
        'flag'        => 'M3 3v1.5M3 21v-6m0 0l2.77-.693a9 9 0 016.208.682l.108.054a9 9 0 006.086.71l3.114-.732a48.524 48.524 0 01-.005-10.499l-3.11.732a9 9 0 01-6.085-.711l-.108-.054a9 9 0 00-6.208-.682L3 4.5M3 15V4.5',
        'trend'       => 'M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941',
        'bell'        => 'M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0',
    ];

    $role                = auth()->user()?->role;
    $isStudent           = $role === \App\Enums\UserRole::Student;
    $isCompanySupervisor = $role === \App\Enums\UserRole::CompanySupervisor;
    $isCoordinator       = $role === \App\Enums\UserRole::Coordinator;
    $isFacultySupervisor = $role === \App\Enums\UserRole::FacultySupervisor;

    if ($isStudent) {
        // Interns: ordered the way an internship goes, with a short heading over each part
        $sections = [
            'Intern' => [
                ['label' => 'Overview',       'route' => 'dashboard',                   'icon' => 'overview'],
            ],
            'Placement' => [
                ['label' => 'Requirements',   'route' => 'student.requirements.index',  'icon' => 'document'],
                ['label' => 'Companies',      'route' => 'student.companies.index',     'icon' => 'companies'],
            ],
            'Daily work' => [
                ['label' => 'Attendance',     'route' => 'student.attendance.index',    'icon' => 'clock'],
                ['label' => 'Tasks',          'route' => 'student.tasks.index',         'icon' => 'tasks'],
                ['label' => 'Accomplishment', 'route' => 'student.accomplishment.index', 'icon' => 'pencil'],
            ],
            'My performance' => [
                ['label' => 'Progress',       'route' => 'student.progress.index',      'icon' => 'trend'],
                ['label' => 'Evaluations',    'route' => 'student.evaluations.index',   'icon' => 'evaluations'],
            ],
        ];
        // The action plan is only for students who are at risk (or already have one open)
        $me = auth()->user()->student;
        if ($me && ($me->isAtRisk() || $me->openActionPlan())) {
            $sections['My performance'][] = ['label' => 'Action plan', 'route' => 'student.plan.index', 'icon' => 'flag'];
        }
    } elseif ($isCompanySupervisor) {
        // Company supervisors verify attendance, evaluate interns and review applications
        $sections = [
            'Company Supervisor' => [
                ['label' => 'Overview',          'route' => 'dashboard',                    'icon' => 'overview'],
                ['label' => 'Start dates',       'route' => 'supervisor.starts.index', 'group' => 'Attendance', 'icon' => 'schedule', 'badge' => \App\Models\Placement::withoutGlobalScopes()->active()->where('awaiting_start', true)->where('company_id', auth()->user()->company_id)->count() ?: null],
                ['label' => 'Verify attendance', 'route' => 'supervisor.attendance.index', 'group' => 'Attendance',  'icon' => 'clock'],
                ['label' => 'Notifications',     'route' => 'inbox.index', 'icon' => 'bell'],
                ['label' => 'Corrections',       'route' => 'supervisor.corrections.index', 'group' => 'Attendance', 'icon' => 'clock', 'badge' => \App\Models\AttendanceCorrection::where('status', 'pending')->whereHas('student', fn ($q) => $q->where('company_id', auth()->user()->company_id))->count() ?: null],
                ['label' => 'Rest-day work', 'route' => 'supervisor.restdays.index', 'group' => 'Attendance', 'icon' => 'clock', 'badge' => \App\Models\RestDayRequest::where('status', 'pending')->whereHas('student', fn ($q) => $q->where('company_id', auth()->user()->company_id))->count() ?: null],
                ['label' => 'Due date requests', 'route' => 'supervisor.reschedules.index', 'group' => 'Interns', 'icon' => 'schedule', 'badge' => \App\Models\TaskRescheduleRequest::where('status', 'pending')->whereHas('student', fn ($q) => $q->where('company_id', auth()->user()->company_id))->count() + \App\Models\CatchupPlan::where('status', 'pending')->whereHas('student', fn ($q) => $q->where('company_id', auth()->user()->company_id))->count() ?: null],
                ['label' => 'Evaluate interns',  'route' => 'supervisor.evaluations.index', 'group' => 'Interns', 'icon' => 'evaluations'],
                ['label' => 'Applications',      'route' => 'supervisor.applications.index', 'group' => 'Interns', 'icon' => 'students'],
                ['label' => 'Assign Tasks',      'route' => 'supervisor.assigntasks.index', 'group' => 'Interns',      'icon' => 'analytics'],
                ['label' => 'Company profile',   'route' => 'supervisor.company.edit', 'icon' => 'companies'],
            ],
        ];
    } elseif ($isFacultySupervisor) {
        // Faculty supervisors monitor their assigned students
        $sections = [
            'Faculty Supervisor' => [
                ['label' => 'Overview',     'route' => 'dashboard',          'icon' => 'overview'],
                ['label' => 'My students',  'route' => 'faculty.students.index', 'icon' => 'students',
                 'badge' => \App\Models\Student::where('faculty_id', auth()->id())->count() ?: null],
                ['label' => 'Analytics',    'route' => 'analytics.index', 'group' => 'Monitoring', 'icon' => 'analytics'],
                ['label' => 'Schedule',      'route' => 'schedule.index', 'icon' => 'schedule'],
                ['label' => 'Notifications', 'route' => 'inbox.index', 'icon' => 'bell'],
                ['label' => 'Companies',    'route' => 'companies.index', 'group' => 'Placement',    'icon' => 'companies'],
                ['label' => 'Placements',   'route' => 'placements.index', 'group' => 'Placement',   'icon' => 'companies', 'badge' => \App\Models\Student::whereNull('company_id')->count() ?: null],
                ['label' => 'Requirements', 'route' => 'requirements.index', 'group' => 'Placement', 'icon' => 'document',  'badge' => \App\Models\RequirementSubmission::where('status', 'submitted')->count() ?: null],
                ['label' => 'Monitoring',   'route' => 'monitoring.index', 'group' => 'Monitoring',   'icon' => 'eye', 'match' => ['monitoring.index', 'monitoring-reports.index']],
                ['label' => 'Action plans', 'route' => 'plans.index',        'group' => 'Monitoring', 'icon' => 'flag', 'badge' => \App\Models\ActionPlan::where('status', 'pending')
                    ->when($isFacultySupervisor, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('faculty_id', auth()->id())))->count() ?: null],
                ['label' => 'Reports',      'route' => 'reports.index', 'group' => 'Monitoring',      'icon' => 'analytics'],
                ['label' => 'Applications', 'route' => 'applications.index', 'group' => 'Placement', 'icon' => 'document'],
            ],
        ];
    } else {
        $sections = [
            'Workspace' => [
                ['label' => 'Overview',  'route' => 'dashboard',       'icon' => 'overview'],
                ['label' => 'Students',  'route' => 'students.index',  'icon' => 'students'],
                ['label' => 'Companies', 'route' => 'companies.index', 'icon' => 'companies'],
            ],
        ];

        // Coordinators run the OJT program. Administrators get a view-only copy of the oversight pages (see below).
        if ($role === \App\Enums\UserRole::Coordinator) {
            // Ordered the way a coordinator works: placing interns, following them, then their college's setup.
            // Placement (Placements, Applications, Requirements, Completion) and Insights (Monitoring, Reports, Analytics)
            // collapse into one tabbed entry each, see NavHubs.
            $sections['Coordinator'] = [
                ['label' => 'Placements',   'route' => 'placements.index',   'group' => 'Placement', 'icon' => 'companies', 'badge' => \App\Models\Student::whereNull('company_id')->count() ?: null],
                ['label' => 'Applications', 'route' => 'applications.index', 'group' => 'Placement', 'icon' => 'document', 'badge' => \App\Models\Application::where('status', 'pending')->whereHas('student')->count() ?: null],
                ['label' => 'Requirements', 'route' => 'requirements.index', 'group' => 'Placement', 'icon' => 'document',  'badge' => \App\Models\RequirementSubmission::where('status', 'submitted')->count() ?: null],
                ['label' => 'Completion',   'route' => 'completion.index',   'group' => 'Placement', 'icon' => 'document'],
                ['label' => 'Monitoring',   'route' => 'monitoring.index',   'group' => 'Monitoring', 'icon' => 'eye', 'match' => ['monitoring.index', 'monitoring-reports.index']],
                ['label' => 'Reports',      'route' => 'reports.index',      'group' => 'Monitoring', 'icon' => 'analytics'],
                ['label' => 'Analytics',    'route' => 'analytics.index',    'group' => 'Monitoring', 'icon' => 'analytics'],
                ['label' => 'Action plans', 'route' => 'plans.index', 'icon' => 'flag', 'badge' => \App\Models\ActionPlan::where('status', 'pending')
                    ->when($isFacultySupervisor, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('faculty_id', auth()->id())))->count() ?: null],
                ['label' => 'Evaluations',  'route' => 'evaluations.index', 'icon' => 'evaluations', 'badge' => \App\Models\Evaluation::awaitingReview()->count()],
            ];

            $sections['My college'] = [
                ['label' => 'Faculty supervisors', 'route' => 'college.faculty.index', 'icon' => 'students', 'badge' => \App\Models\User::where('role', 'faculty_supervisor')->where('status', 'pending')->where('department', auth()->user()->college?->name)->count() ?: null],
                ['label' => 'Evaluation form',     'route' => 'evaluation-form.edit', 'icon' => 'document'],
                ['label' => 'College profile',     'route' => 'college.profile', 'icon' => 'programs'],
                ['label' => 'Risk indicators',     'route' => 'risk-settings.edit', 'icon' => 'settings'],
            ];

            $sections['Planning'] = [
                ['label' => 'Schedule',      'route' => 'schedule.index', 'icon' => 'schedule'],
                ['label' => 'Notifications', 'route' => 'coordinator.notifications.index', 'icon' => 'bell', 'badge' => \App\Models\Evaluation::awaitingReview()->count()],
            ];

        }

        if ($role === \App\Enums\UserRole::Administrator) {
            $pendingUsers = \App\Models\User::where('status', 'pending')->count();

            // View-only oversight of the program (no scheduling, no coordinator inbox)
            $sections['Oversight (view only)'] = [
                ['label' => 'Placements',   'route' => 'placements.index',   'group' => 'Placement',  'icon' => 'companies'],
                ['label' => 'Requirements', 'route' => 'requirements.index', 'group' => 'Placement',  'icon' => 'document'],
                ['label' => 'Applications', 'route' => 'applications.index', 'group' => 'Placement',  'icon' => 'document'],
                ['label' => 'Completion',   'route' => 'completion.index',   'group' => 'Placement',  'icon' => 'document'],
                ['label' => 'Action plans', 'route' => 'plans.index',        'group' => 'Monitoring', 'icon' => 'flag'],
            ];

            $sections['Administration'] = [
                ['label' => 'Users',    'route' => 'admin.users.index',    'icon' => 'students', 'badge' => $pendingUsers ?: null],
                ['label' => 'Colleges', 'route' => 'admin.colleges.index', 'icon' => 'programs'],
                ['label' => 'Programs', 'route' => 'admin.programs.index', 'icon' => 'programs'],
                ['label' => 'Notifications', 'route' => 'inbox.index', 'icon' => 'bell'],
                ['label' => 'Holidays', 'route' => 'admin.holidays.index', 'group' => 'System', 'icon' => 'schedule'],
                ['label' => 'Backups', 'route' => 'admin.backups.index', 'group' => 'System', 'icon' => 'document'],
                ['label' => 'Audit trail', 'route' => 'admin.audit.index', 'group' => 'System', 'icon' => 'document'],
                ['label' => 'Settings', 'route' => 'admin.settings.edit', 'group' => 'System',  'icon' => 'settings'],
            ];
        }
    }

    $sections['Account'] = $isStudent
        ? [['label' => 'Notifications', 'route' => 'student.notifications.index', 'icon' => 'bell'], ['label' => 'Account', 'route' => 'account.password', 'icon' => 'settings']]
        : [['label' => 'Account', 'route' => 'account.password', 'icon' => 'settings']];

    // Placement and Insights pages share one sidebar entry each; the pages themselves are tabs (see x-hub-tabs)
    $hubs = \App\Support\NavHubs::forRole($role);
    if ($hubs) {
        foreach ($sections as $title => $items) {
            $merged = [];
            $at = [];
            foreach ($items as $it) {
                $hubName = \App\Support\NavHubs::hubOf($it['route'], $hubs);
                if ($hubName) {
                    if (! isset($at[$hubName])) {
                        $at[$hubName] = count($merged);
                        $merged[] = [
                            'label' => $hubName,
                            'route' => $hubs[$hubName]['items'][0]['route'],
                            'icon'  => $hubs[$hubName]['icon'],
                            'match' => collect($hubs[$hubName]['items'])->flatMap(fn ($i) => $i['match'] ?? [$i['route']])->all(),
                            'badge' => 0,
                        ];
                    }
                    $merged[$at[$hubName]]['badge'] += (int) ($it['badge'] ?? 0);
                    continue;
                }
                if (in_array($it['group'] ?? null, ['Placement', 'Monitoring'], true)) {
                    unset($it['group']);
                }
                $merged[] = $it;
            }
            foreach ($merged as $k => $m) {
                if (array_key_exists('badge', $m) && ! $m['badge']) {
                    $merged[$k]['badge'] = null;
                }
            }
            $sections[$title] = $merged;
        }
    }

    // The insight card only appears for roles that have content for it
    $myStudent = $isStudent ? auth()->user()?->student : null;
    $atRiskCount = ($isCoordinator || $isFacultySupervisor)
        ? \App\Models\Student::whereIn('risk_level', ['medium', 'high'])
            ->when($isFacultySupervisor, fn ($q) => $q->where('faculty_id', auth()->id()))->count()
        : 0;
    $toVerifyCount = $isCompanySupervisor
        ? \App\Models\AttendanceLog::whereNull('verified_at')
            ->whereHas('student', fn ($q) => $q->where('company_id', auth()->user()->company_id))->count()
        : 0;

    $showInsight = $isStudent || $isCompanySupervisor || $isCoordinator || $isFacultySupervisor;
@endphp

<aside class="fixed inset-y-0 left-0 z-40 flex w-72 max-w-[85vw] shrink-0 flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:static lg:z-auto lg:max-w-none lg:translate-x-0"
       :class="navOpen ? 'translate-x-0' : '-translate-x-full'"
       @click="if ($event.target.closest('a')) navOpen = false">
    {{-- Brand --}}
    <div class="flex items-center gap-3 px-8 pt-8 pb-6">
        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-600 shadow-lg shadow-blue-600/30">
            <svg class="h-6 w-6 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 17l5-5 3 3 6-7" />
                <path d="M14 8h5v5" />
            </svg>
        </div>
        <div>
            <p class="text-xl font-semibold leading-tight text-slate-900">IntelliOJT</p>
        </div>
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 overflow-y-auto px-5">
        @foreach ($sections as $title => $items)
            @if ($isStudent && ! in_array($title, ['Intern', 'Account'], true))
                <p class="mb-1 mt-6 px-4 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $title }}</p>
            @else
                <div class="{{ $loop->first ? 'mt-4' : ($isStudent ? 'mt-4' : 'my-5 border-t border-slate-100') }}" aria-label="{{ $title }}"></div>
            @endif
            @php
                // Items that share a 'group' collapse under one heading, placed where the group's first item sits
                $entries = [];
                foreach ($items as $it) {
                    if (empty($it['group'])) {
                        $entries[] = ['single' => $it];
                    } elseif (! isset($entries['g:' . $it['group']])) {
                        $entries['g:' . $it['group']] = ['group' => $it['group'], 'items' => [$it]];
                    } else {
                        $entries['g:' . $it['group']]['items'][] = $it;
                    }
                }
            @endphp
            <ul class="space-y-1">
                @foreach ($entries as $entry)
                    @if (isset($entry['single']))
                        @php $item = $entry['single']; $active = collect($item['match'] ?? [$item['route']])->contains(fn ($r) => request()->routeIs($r . '*')); @endphp
                        <li>
                            <a href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
                               @class([
                                   'group relative flex items-center gap-3 rounded-xl px-4 py-3 text-[15px] font-medium transition',
                                   'bg-blue-50 text-blue-700' => $active,
                                   'text-slate-500 hover:bg-slate-50 hover:text-slate-800' => ! $active,
                               ])>
                                @if ($active)
                                    <span class="absolute -left-5 top-1/2 h-8 w-1 -translate-y-1/2 rounded-r-full bg-blue-600"></span>
                                @endif

                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="{{ $icons[$item['icon']] ?? $icons['overview'] }}" />
                                </svg>

                                <span class="flex-1">{{ $item['label'] }}</span>

                                @if (! empty($item['badge']))
                                    <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-700">{{ $item['badge'] }}</span>
                                @endif
                            </a>
                        </li>
                    @else
                        @php
                            $groupActive = collect($entry['items'])->contains(fn ($i) => collect($i['match'] ?? [$i['route']])->contains(fn ($r) => request()->routeIs($r . '*')));
                            $groupBadge  = collect($entry['items'])->sum(fn ($i) => (int) ($i['badge'] ?? 0));
                            $storeKey    = 'nav:' . \Illuminate\Support\Str::slug($entry['group']);
                        @endphp
                        {{-- Collapsible group: opens by itself when one of its pages is showing; remembers the choice --}}
                        <li x-data="{ open: {{ $groupActive ? 'true' : 'false' }} || (() => { try { return localStorage.getItem('{{ $storeKey }}') === '1'; } catch (e) { return false; } })() }"
                            x-init="$watch('open', v => { try { localStorage.setItem('{{ $storeKey }}', v ? '1' : '0'); } catch (e) {} })">
                            <button type="button" @click="open = !open" :aria-expanded="open"
                                    @class([
                                        'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-[15px] font-medium transition',
                                        'text-blue-700' => $groupActive,
                                        'text-slate-500 hover:bg-slate-50 hover:text-slate-800' => ! $groupActive,
                                    ])>
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="{{ $icons[$entry['items'][0]['icon']] ?? $icons['overview'] }}" />
                                </svg>
                                <span class="flex-1">{{ $entry['group'] }}</span>
                                @if ($groupBadge)
                                    <span x-show="!open" class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-700">{{ $groupBadge }}</span>
                                @endif
                                <svg class="h-4 w-4 transition-transform" :class="open ? 'rotate-90' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 5l7 7-7 7" />
                                </svg>
                            </button>

                            <ul x-show="open" x-cloak x-transition.opacity.duration.150ms class="ml-5 mt-1 space-y-0.5 border-l border-slate-100 pl-3">
                                @foreach ($entry['items'] as $item)
                                    @php $active = collect($item['match'] ?? [$item['route']])->contains(fn ($r) => request()->routeIs($r . '*')); @endphp
                                    <li>
                                        <a href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
                                           @class([
                                               'flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition',
                                               'bg-blue-50 text-blue-700' => $active,
                                               'text-slate-500 hover:bg-slate-50 hover:text-slate-800' => ! $active,
                                           ])>
                                            <span class="flex-1">{{ $item['label'] }}</span>
                                            @if (! empty($item['badge']))
                                                <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-700">{{ $item['badge'] }}</span>
                                            @endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endif
                @endforeach
            </ul>
        @endforeach
    </nav>

    {{-- Insight card (hidden for roles without content, e.g. administrators) --}}
    @if ($showInsight)
        <div class="m-5 rounded-2xl border border-blue-100 bg-blue-50/60 p-5">
            <div class="mb-3 flex h-9 w-9 items-center justify-center rounded-lg bg-blue-600 text-white">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                    <path d="{{ $icons['sparkles'] }}" />
                </svg>
            </div>

            @if ($isStudent)
                <p class="font-semibold text-slate-900">Your progress</p>
                <p class="mt-1 text-sm text-slate-500">
                    @if ($myStudent) {{ $myStudent->rendered_hours }} of {{ $myStudent->required_hours }} hours rendered. Keep it up! @else Your hours will show here once your account is linked. @endif
                </p>
                <a href="{{ Route::has('student.progress.index') ? route('student.progress.index') : '#' }}"
                   class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-blue-700 hover:text-blue-800">
                    View progress
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                </a>
            @elseif ($isCompanySupervisor)
                <p class="font-semibold text-slate-900">Pending review</p>
                <p class="mt-1 text-sm text-slate-500">{{ $toVerifyCount ? $toVerifyCount . ' time record' . ($toVerifyCount === 1 ? '' : 's') . ' waiting for verification.' : 'No time records are waiting for verification.' }}</p>
                <a href="{{ Route::has('supervisor.attendance.index') ? route('supervisor.attendance.index') : '#' }}"
                   class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-blue-700 hover:text-blue-800">
                    Verify now
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                </a>
            @else
                {{-- Coordinator and faculty supervisor --}}
                <p class="font-semibold text-slate-900">Predictive insight</p>
                <p class="mt-1 text-sm text-slate-500">{{ $atRiskCount ? $atRiskCount . ' student' . ($atRiskCount === 1 ? '' : 's') . ' need early intervention.' : 'No students need intervention right now.' }}</p>
                <a href="{{ $isCoordinator && Route::has('monitoring.index') ? route('monitoring.index') : (Route::has('analytics.index') && ! $isFacultySupervisor ? route('analytics.index') : '#') }}" class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-blue-700 hover:text-blue-800">
                    View analysis
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                </a>
            @endif
        </div>
    @endif
</aside>
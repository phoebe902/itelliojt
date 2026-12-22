{{-- ============================================================
     1. DATA + PREDICTION
     Every ??= value below is a sample fallback: pass the real value
     from your controller and it takes over.

     The prediction is built from the weekly tasks the host company
     assigned in "Assign tasks" ($assignedWeeks), not from attendance.
     Hours count once the company supervisor verifies the attendance day. Weekly tasks show the work delivered and are used for the per-task dates.
     ============================================================ --}}
@php
    $icons = [
        'check'    => 'M4.5 12.75l6 6 9-13.5',
        'calendar' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
        'alert'    => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z',
        'arrow'    => 'M8.25 4.5l7.5 7.5-7.5 7.5',
    ];

    $link = fn (string $name) => \Illuminate\Support\Facades\Route::has($name) ? route($name) : '#';

    $today        = now()->startOfDay();
    $deadline     = \Carbon\Carbon::parse($deadline ?? '2026-12-18')->startOfDay();
    $required   ??= 456;           // same OJT total used on the Assign tasks page
    $hoursPerWeek = 40;
    $dailyHours   = 8;
    $extendedHours = 10;

    // ---- Company-assigned weekly tasks (sample dates are relative to today) ----
    // status: approved | submitted | revision | in_progress | upcoming

    $assignedWeeks = collect($assignedWeeks ?? [
    ])->map(function ($w) use ($hoursPerWeek) {
        $w += ['hours' => $hoursPerWeek, 'submittedOn' => null, 'approvedOn' => null, 'note' => ''];
        $w['dueAt']       = \Carbon\Carbon::parse($w['due'])->startOfDay();
        $w['submittedAt'] = $w['submittedOn'] ? \Carbon\Carbon::parse($w['submittedOn'])->startOfDay() : null;
        $w['approvedAt']  = $w['approvedOn'] ? \Carbon\Carbon::parse($w['approvedOn'])->startOfDay() : null;
        // "overdue" is a display state: still being worked on after its due date
        $w['view'] = ($w['status'] === 'in_progress' && $w['dueAt']->lt(now()->startOfDay())) ? 'overdue' : $w['status'];
        return $w;
    })->sortBy('no')->values();

    $statusUi = [
        'approved'    => ['label' => 'Approved',     'badge' => 'bg-emerald-50 text-emerald-700', 'bar' => 'bg-emerald-500'],
        'submitted'   => ['label' => 'In review',    'badge' => 'bg-amber-50 text-amber-700',     'bar' => 'bg-blue-300'],
        'revision'    => ['label' => 'Revision',     'badge' => 'bg-amber-50 text-amber-700',     'bar' => 'bg-amber-400'],
        'in_progress' => ['label' => 'In progress',  'badge' => 'bg-blue-50 text-blue-700',       'bar' => 'bg-blue-600'],
        'overdue'     => ['label' => 'Overdue',      'badge' => 'bg-rose-50 text-rose-700',       'bar' => 'bg-rose-500'],
        'upcoming'    => ['label' => 'Upcoming',     'badge' => 'bg-slate-100 text-slate-600',    'bar' => 'bg-slate-200'],
    ];

    // ---- Your habits, learned from approved weeks ----
    $finished   = $assignedWeeks->where('status', 'approved');
    $avgLate    = (int) round($finished->filter(fn ($w) => $w['submittedAt'])
                    ->avg(fn ($w) => max(0, $w['dueAt']->diffInDays($w['submittedAt'], false))) ?? 0);   // days after the due date you usually submit
    $reviewLag  = (int) round($finished->filter(fn ($w) => $w['submittedAt'] && $w['approvedAt'])
                    ->avg(fn ($w) => max(0, $w['submittedAt']->diffInDays($w['approvedAt'], false))) ?? 2); // days your supervisor takes to approve

    // Days of work still needed for a task in each state (tune to your program)
    $effortDays = ['revision' => 3, 'in_progress' => 4, 'overdue' => 5, 'upcoming' => 7];

    // ---- Walk through the remaining tasks in order ----
    $cursor   = $today->copy();   // when you can start the next task
    $forecast = [];               // per task: finish date, credit date, days past due

    foreach ($assignedWeeks as $w) {
        if ($w['status'] === 'approved') {
            continue;
        }

        if ($w['status'] === 'submitted') {
            $eta = $w['submittedAt']->copy()->addDays($reviewLag);
            if ($eta->lt($today)) {
                $eta = $today->copy()->addDay();
            }
            $forecast[$w['no']] = ['work' => $w['submittedAt']->copy(), 'eta' => $eta, 'lateDays' => 0];
            continue;
        }

        $work     = $w['dueAt']->copy()->addDays($avgLate);                       // you usually finish a bit after the due date
        $earliest = $cursor->copy()->addDays($effortDays[$w['view']] ?? 7);       // but not before you have time to do the work
        if ($earliest->gt($work)) {
            $work = $earliest;
        }
        $cursor = $work->copy();

        $forecast[$w['no']] = [
            'work'     => $work,
            'eta'      => $work->copy()->addDays($reviewLag),
            'lateDays' => max(0, (int) round($w['dueAt']->diffInDays($work, false))),
        ];
    }

    // ---- Hours the company has not assigned yet ----
    $assignedHours = $assignedWeeks->sum('hours');
    $unassigned    = max(0, $required - $assignedHours);
    $virtual       = [];
    $left          = $unassigned;
    while ($left > 0 && count($virtual) < 12) {
        $h      = min($hoursPerWeek, $left);
        $work   = $cursor->copy()->addDays(7);
        $cursor = $work->copy();
        $virtual[] = ['hours' => $h, 'work' => $work, 'eta' => $work->copy()->addDays($reviewLag)];
        $left -= $h;
    }

    // ---- Totals ----
    // Official hours = verified attendance. Without attendance data the page falls back to approved tasks.
    $credited  = $attendance['verified'] ?? $assignedWeeks->where('status', 'approved')->sum('hours');
    $pending   = $attendance['pending'] ?? $assignedWeeks->where('status', 'submitted')->sum('hours');
    $remaining = max(0, $required - $credited);
    $toDo      = max(0, $remaining - $pending);       // hours of work not yet handed in

    $percent    = min(100, round(($credited / $required) * 100));
    $pendingPct = min(100 - $percent, ($pending / $required) * 100);
    $r          = 80;
    $circ       = 2 * M_PI * $r;
    $dash       = $circ * $percent / 100;
    $pendDash   = $circ * $pendingPct / 100;

    // ---- Prediction ----
    $items = collect();
    foreach ($assignedWeeks->where('status', '!=', 'approved') as $w) {
        $items->push(['hours' => $w['hours'], 'work' => $forecast[$w['no']]['work'], 'eta' => $forecast[$w['no']]['eta']]);
    }
    foreach ($virtual as $v) {
        $items->push($v);
    }

    $byDeadline = isset($attendance)
        ? min($remaining, $pending + $attendance['dailyPace'] * $attendance['workdaysLeft'])   // hours already logged plus your recent pace
        : $items->filter(fn ($i) => $i['eta']->lte($deadline))->sum('hours');
    $projected  = $credited + $byDeadline;                          // hours credited by the deadline
    $shortfall  = max(0, $required - $projected);
    $coverage   = $remaining > 0 ? $byDeadline / $remaining : 1;

    $paceFinish = $items->isNotEmpty() ? $items->sortBy(fn ($i) => $i['eta']->timestamp)->last()['eta'] : null;
    if (isset($attendance)) {
        // Finish date at your recent pace: working days needed for what is not yet verified, plus a day to verify
        $paceFinish = null;
        if ($remaining > 0 && $attendance['dailyPace'] > 0) {
            $needDays   = (int) ceil(max(0, $remaining - $pending) / $attendance['dailyPace']);
            $paceFinish = $today->copy();
            while ($needDays > 0) {
                $paceFinish->addDay();
                if ($paceFinish->isWeekday()) {
                    $needDays--;
                }
            }
            $paceFinish->addDay();
        }
    }
    $lastWork   = $items->isNotEmpty() ? $items->sortBy(fn ($i) => $i['work']->timestamp)->last()['work'] : $today;
    $finishLate = $remaining > 0 && $paceFinish && $paceFinish->gt($deadline);
    $daysPast   = $finishLate ? (int) $deadline->diffInDays($paceFinish) : 0;

    $daysLeft  = max(0, (int) ceil($today->diffInDays($deadline, false)));
    $weeksLeft = max(($daysLeft - $reviewLag) / 7, 0.14);           // leave time for the final review
    $pace      = $toDo > 0 ? $toDo / max(1, $today->diffInDays($lastWork, false)) * 7 : 0;   // h/week at your forecast
    $needed    = $toDo / $weeksLeft;                                // h/week needed to finish on time

    $level = $remaining === 0 ? 'done' : ($coverage >= 1 ? 'on_track' : ($coverage >= 0.6 ? 'at_risk' : 'critical'));
    $isAtRisk = in_array($level, ['at_risk', 'critical'], true);

    $riskUi = [
        'done'     => ['label' => 'Completed',       'badge' => 'bg-emerald-50 text-emerald-700'],
        'on_track' => ['label' => 'On track',        'badge' => 'bg-emerald-50 text-emerald-700'],
        'at_risk'  => ['label' => 'At risk',         'badge' => 'bg-amber-50 text-amber-700'],
        'critical' => ['label' => 'Behind schedule', 'badge' => 'bg-rose-50 text-rose-700'],
    ][$level];

    // What is driving the forecast
    $overdueCount  = $assignedWeeks->where('view', 'overdue')->count();
    $revisionCount = $assignedWeeks->where('status', 'revision')->count();
    $factors = [];
    if ($overdueCount)  { $factors[] = $overdueCount . ' weekly task' . ($overdueCount > 1 ? 's are' : ' is') . ' past the due date'; }
    if ($revisionCount) { $factors[] = $revisionCount . ' task' . ($revisionCount > 1 ? 's need' : ' needs') . ' a revision from your supervisor'; }
    if ($avgLate > 0)   { $factors[] = 'Past tasks were submitted about ' . $avgLate . ' day' . ($avgLate > 1 ? 's' : '') . ' after the due date'; }
    if ($reviewLag > 0) { $factors[] = 'Approval usually takes your supervisor about ' . $reviewLag . ' day' . ($reviewLag > 1 ? 's' : ''); }
    if ($unassigned > 0) { $factors[] = $unassigned . ' h of your program have not been assigned by your company yet'; }

    // ---- Catch-up plans (only built when at risk) ----
    $plans = [];
    $recommended = null;
    $schedules = [];

    if ($isAtRisk) {
        $need        = $needed * 1.1;                                              // 10% buffer for absences
        $typicalDays = max(1, min(5, (int) round($pace / $dailyHours)));

        $defs = [
            ['key' => 'standard', 'title' => 'Submit every task on time', 'blurb' => 'Keep 8-hour days and attend all your scheduled weekdays so each weekly task is handed in by its due date.', 'weekdays' => (int) ceil($need / $dailyHours),     'weekend' => 0, 'hours' => $dailyHours],
            ['key' => 'longer',   'title' => 'Longer duty days',          'blurb' => "Render {$extendedHours} hours instead of {$dailyHours} on the days you attend, to finish tasks sooner.",            'weekdays' => (int) ceil($need / $extendedHours), 'weekend' => 0, 'hours' => $extendedHours],
            ['key' => 'weekend',  'title' => 'Add weekend duty',          'blurb' => 'Keep your usual weekdays and use weekend duty to finish the backlog.',                                            'weekdays' => $typicalDays, 'weekend' => (int) max(1, ceil(max($need - $typicalDays * $dailyHours, 0) / $dailyHours)), 'hours' => $dailyHours],
        ];

        foreach ($defs as $p) {
            $weekly   = ($p['weekdays'] + $p['weekend']) * $p['hours'];
            $feasible = $p['weekdays'] <= 5 && $p['weekend'] <= 2 && $weekly > 0;
            $finish   = $feasible ? $today->copy()->addDays((int) ceil(($toDo / $weekly) * 7) + $reviewLag) : null;

            $schedule = $p['weekdays'] . ' weekday' . ($p['weekdays'] > 1 ? 's' : '') . ' × ' . $p['hours'] . ' h';
            if ($p['weekend']) {
                $schedule .= ' + ' . ($p['weekend'] === 1 ? 'Saturday' : 'Sat & Sun') . ' × ' . $p['hours'] . ' h';
            }

            $plans[] = $p + [
                'weekly'    => $weekly,
                'feasible'  => $feasible,
                'finish'    => $finish,
                'daysEarly' => ($finish && $finish->lte($deadline)) ? (int) $finish->diffInDays($deadline) : 0,
                'schedule'  => $schedule,
            ];
        }

        $recommended = collect($plans)->firstWhere('feasible', true)['key'] ?? null;

        // ---- Rearranged task order: quickest credit first ----
        $priority = ['revision' => 1, 'overdue' => 2, 'in_progress' => 3, 'upcoming' => 4];

        $queue = $assignedWeeks->whereNotIn('status', ['approved', 'submitted'])
            ->sortBy(fn ($w) => $priority[$w['view']] * 100 + $w['no'])
            ->map(fn ($w) => [
                'label'     => 'Week ' . $w['no'],
                'title'     => $w['title'],
                'hours'     => $w['hours'],
                'view'      => $w['view'],
                'viewLabel' => $statusUi[$w['view']]['label'],
                'due'       => $w['dueAt'],
                'before'    => $forecast[$w['no']]['eta'],
                'origStart' => $w['dueAt']->copy()->subDays(6),   // the Monday of its original week
                'assigned'  => true,
            ])->values()->all();

        foreach ($virtual as $v) {
            $queue[] = [
                'label' => 'Not yet assigned', 'title' => $v['hours'] . ' h your company still has to assign',
                'hours' => $v['hours'], 'view' => 'unassigned', 'viewLabel' => 'Unassigned',
                'due' => null, 'before' => $v['eta'], 'origStart' => null, 'assigned' => false,
            ];
        }

        // Already handed in: these stay as they are
        $waiting = $assignedWeeks->where('status', 'submitted')->map(fn ($w) => [
            'label'  => 'Week ' . $w['no'],
            'title'  => $w['title'],
            'credit' => $forecast[$w['no']]['eta']->format('M j'),
        ])->values()->all();

        // ---- One schedule per feasible plan: same tasks, different pace ----
        foreach ($plans as $p) {
            if (! $p['feasible'] || empty($queue)) {
                continue;
            }

            $cum  = 0;
            $rows = [];
            foreach ($queue as $i => $q) {
                $startDay = (int) floor($cum / $p['weekly'] * 7);
                $cum     += $q['hours'];
                $endDay   = (int) ceil($cum / $p['weekly'] * 7);

                $start  = $today->copy()->addDays($startDay);
                $finish = $today->copy()->addDays($endDay);
                $credit = $finish->copy()->addDays($reviewLag);

                $rows[] = [
                    'n'         => $i + 1,
                    'label'     => $q['label'],
                    'title'     => $q['title'],
                    'hours'     => $q['hours'],
                    'view'      => $q['view'],
                    'viewLabel' => $q['viewLabel'],
                    'start'     => $start->format('M j'),
                    'finish'    => $finish->format('M j'),
                    'credit'    => $credit->format('M j'),
                    'due'       => $q['due'] ? $q['due']->format('M j') : null,
                    'lateDays'  => $q['due'] ? max(0, (int) round($q['due']->diffInDays($finish, false))) : 0,
                    'before'    => $q['before']->format('M j'),
                    'shift'     => (int) round($credit->diffInDays($q['before'], false)),   // + = credited earlier than before
                    'late'      => $credit->gt($deadline),
                    'release'   => $q['assigned'] && $q['view'] === 'upcoming' && $start->lt($q['origStart']),
                    'assign'    => ! $q['assigned'],
                    'startDay'  => $startDay,
                    'endDay'    => $endDay,
                ];
            }

            $spanDays = max($daysLeft, $endDay + $reviewLag, 1);
            foreach ($rows as &$row) {
                $row['left']  = round($row['startDay'] / $spanDays * 100, 1);
                $row['width'] = max(3, round(($row['endDay'] - $row['startDay']) / $spanDays * 100, 1));
            }
            unset($row);

            $schedules[$p['key']] = [
                'title'       => $p['title'],
                'pattern'     => $p['schedule'],
                'rows'        => $rows,
                'waiting'     => $waiting,
                'finish'      => end($rows)['credit'],
                'onTime'      => collect($rows)->where('late', false)->count(),
                'total'       => count($rows),
                'deadlinePct' => round(min(100, $daysLeft / $spanDays * 100), 1),
            ];
        }
    }
@endphp

<x-layouts.app title="My progress">

    {{-- ============================================================
         2. HEADER
         ============================================================ --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Training overview</p>
            <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">My progress</h1>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3 shadow-sm">
            <p class="text-xs text-slate-400">Host company</p>
            <p class="text-sm font-semibold text-slate-900">{{ $company?->name ?? 'Not placed yet' }}</p>
            @if ($company)
                <p class="text-[11px] text-slate-400">Supervisor: {{ $company->supervisor_name ?: 'Not assigned yet' }}</p>
            @endif
        </div>
    </div>

    {{-- ============================================================
         3. AT-RISK BANNER
         ============================================================ --}}
    @if ($isAtRisk)
        <div class="mt-6 rounded-2xl border p-5 {{ $level === 'critical' ? 'border-rose-200 bg-rose-50' : 'border-amber-200 bg-amber-50' }}">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-6 w-6 shrink-0 {{ $level === 'critical' ? 'text-rose-600' : 'text-amber-600' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                        <path d="{{ $icons['alert'] }}" />
                    </svg>
                    <div>
                        <p class="text-sm font-semibold {{ $level === 'critical' ? 'text-rose-900' : 'text-amber-900' }}">
                            {{ $level === 'critical' ? 'You are behind schedule' : 'You may not finish on time' }}
                        </p>
                        <p class="mt-1 text-sm {{ $level === 'critical' ? 'text-rose-800' : 'text-amber-800' }}">
                            @if ($paceFinish)
                                Based on your recent attendance, you are expected to reach your required hours around
                                <span class="font-semibold">{{ $paceFinish->format('M j') }}</span>,
                                {{ $daysPast }} day{{ $daysPast === 1 ? '' : 's' }} after the {{ $deadline->format('M j') }} deadline.
                            @else
                                You have no recent attendance logged, so there is not enough to estimate a finish date.
                            @endif
                            About {{ $shortfall }} of {{ $required }} hours would not be rendered in time.
                        </p>

                        @if (count($factors))
                            <ul class="mt-3 space-y-1 text-xs {{ $level === 'critical' ? 'text-rose-800' : 'text-amber-800' }}">
                                @foreach ($factors as $f)
                                    <li class="flex gap-2"><span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-current"></span>{{ $f }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    {{-- only students rated at risk are asked to plan; on-track students never see this --}}
                    @if (auth()->user()->student?->isAtRisk())
                    <a href="{{ route('student.plan.index') }}"
                       class="rounded-xl bg-white px-4 py-2.5 text-sm font-semibold shadow-sm transition hover:bg-slate-50 {{ $level === 'critical' ? 'text-rose-700' : 'text-amber-700' }}">
                        Make an action plan
                    </a>
                    @endif
                    <a href="#catch-up"
                       class="rounded-xl bg-white/70 px-4 py-2.5 text-sm font-semibold shadow-sm transition hover:bg-white {{ $level === 'critical' ? 'text-rose-700' : 'text-amber-700' }}">
                        See catch-up plan
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- ============================================================
         4. HOURS RING + WEEKLY TASK PLAN
         ============================================================ --}}
    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[1fr_2fr]">

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg text-slate-900">Verified hours</h2>

            <div class="relative mx-auto mt-6 h-52 w-52">
                <svg viewBox="0 0 200 200" class="h-full w-full -rotate-90">
                    <circle cx="100" cy="100" r="{{ $r }}" fill="none" class="stroke-slate-100" stroke-width="18" />
                    @if ($pendDash > 0)
                        <circle cx="100" cy="100" r="{{ $r }}" fill="none" class="stroke-blue-200" stroke-width="18"
                                stroke-dasharray="{{ round($pendDash, 2) }} {{ round($circ - $pendDash, 2) }}"
                                stroke-dashoffset="-{{ round($dash, 2) }}" />
                    @endif
                    <circle cx="100" cy="100" r="{{ $r }}" fill="none" class="stroke-blue-600" stroke-width="18"
                            stroke-linecap="round"
                            stroke-dasharray="{{ round($dash, 2) }} {{ round($circ - $dash, 2) }}" />
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span class="text-2xl font-semibold text-slate-900">{{ $percent }}%</span>
                    <span class="text-[10px] text-slate-400">{{ $credited }} of {{ $required }} h</span>
                </div>
            </div>

            <ul class="mt-4 space-y-1.5 text-[11px] text-slate-500">
                <li class="flex items-center justify-between"><span class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>Credited</span><span class="font-semibold text-slate-800">{{ $credited }} h</span></li>
                <li class="flex items-center justify-between"><span class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-blue-200"></span>Waiting for review</span><span class="font-semibold text-slate-800">{{ $pending }} h</span></li>
                <li class="flex items-center justify-between"><span class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-slate-300"></span>Not yet submitted</span><span class="font-semibold text-slate-800">{{ $toDo }} h</span></li>
            </ul>

            <div class="mt-5 flex items-center gap-3 rounded-xl p-4 {{ $finishLate ? 'bg-rose-50' : 'bg-blue-50' }}">
                <svg class="h-6 w-6 shrink-0 {{ $finishLate ? 'text-rose-600' : 'text-blue-600' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                    <path d="{{ $icons['calendar'] }}" />
                </svg>
                <div>
                    <p class="text-[10px] text-slate-400">Expected completion from your assigned tasks</p>
                    <p class="text-sm font-semibold text-slate-800">
                        @if ($remaining === 0)
                            Completed
                        @else
                            {{ $paceFinish ? $paceFinish->format('F j, Y') : 'Waiting for new tasks' }}
                        @endif
                    </p>
                    <p class="text-[11px] {{ $finishLate ? 'font-medium text-rose-600' : 'text-slate-400' }}">Required by {{ $deadline->format('F j, Y') }}</p>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg text-slate-900">Weekly task plan</h2>
                    <p class="mt-1 text-xs text-slate-400">
                        {{ $assignedWeeks->count() }} assigned weeks &middot; {{ $hoursPerWeek }} h each
                        @if ($unassigned > 0) &middot; {{ $unassigned }} h not yet assigned @endif
                    </p>
                </div>
                <span class="rounded-full px-3 py-1 text-[11px] font-semibold {{ $riskUi['badge'] }}">{{ $riskUi['label'] }}</span>
            </div>

            <div class="mt-8 flex h-48 items-end justify-between gap-2">
                @foreach ($assignedWeeks as $w)
                    <div class="flex flex-1 flex-col items-center gap-2" title="Week {{ $w['no'] }}: {{ $w['title'] }}">
                        <span class="text-[11px] font-semibold text-slate-600">{{ $w['status'] === 'approved' ? $w['hours'] : '–' }}</span>
                        <div class="h-32 w-full rounded-xl {{ $statusUi[$w['view']]['bar'] }}"></div>
                        <span class="text-[11px] text-slate-400">W{{ $w['no'] }}</span>
                    </div>
                @endforeach

                @if ($unassigned > 0)
                    <div class="flex flex-1 flex-col items-center gap-2" title="Not yet assigned by your company">
                        <span class="text-[11px] font-semibold text-slate-300">?</span>
                        <div class="h-32 w-full rounded-xl border-2 border-dashed border-slate-200"></div>
                        <span class="text-[11px] text-slate-400">TBA</span>
                    </div>
                @endif
            </div>

            <ul class="mt-5 flex flex-wrap gap-x-4 gap-y-1.5 text-[11px] text-slate-500">
                @foreach (['approved', 'submitted', 'in_progress', 'revision', 'overdue', 'upcoming'] as $k)
                    <li class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full {{ $statusUi[$k]['bar'] }}"></span>{{ $statusUi[$k]['label'] }}</li>
                @endforeach
            </ul>
        </section>
    </div>

    {{-- ============================================================
         5. ASSIGNED TASKS TO COMPLETE
         ============================================================ --}}
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg text-slate-900">Tasks from your company</h2>
            </div>
            <a href="{{ $link('tasks.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 transition hover:text-blue-800">
                Open my tasks
                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['arrow'] }}" /></svg>
            </a>
        </div>

        <ul class="mt-4 divide-y divide-slate-100">
            @forelse ($assignedWeeks->where('status', '!=', 'approved') as $w)
                @php $f = $forecast[$w['no']]; @endphp
                <li class="flex flex-wrap items-center justify-between gap-3 py-4">
                    <div class="flex min-w-0 items-start gap-4">
                        <div class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl border border-slate-200 bg-white">
                            <span class="text-[8px] font-semibold uppercase tracking-wide text-slate-400">Week</span>
                            <span class="text-base font-medium leading-tight text-slate-800">{{ str_pad($w['no'], 2, '0', STR_PAD_LEFT) }}</span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">{{ $w['title'] }}</p>
                            @if ($w['note'])
                                <p class="mt-0.5 text-xs text-slate-400">{{ $w['note'] }}</p>
                            @endif

                            @if ($w['status'] === 'submitted')
                                <p class="mt-1 text-xs font-medium text-amber-600">Expected to be credited about {{ $f['eta']->format('M j') }}</p>
                            @else
                                <p class="mt-1 text-xs font-medium {{ $f['lateDays'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                    Expected to finish {{ $f['work']->format('M j') }}
                                    {{ $f['lateDays'] > 0 ? '(' . $f['lateDays'] . ' day' . ($f['lateDays'] > 1 ? 's' : '') . ' after due)' : '(on time)' }}
                                    &middot; credited about {{ $f['eta']->format('M j') }}
                                </p>
                            @endif

                            @if ($f['eta']->gt($deadline))
                                <p class="mt-0.5 text-[11px] font-medium text-rose-600">This lands after the {{ $deadline->format('M j') }} program deadline.</p>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="text-xs text-slate-500">Due {{ $w['dueAt']->format('M j') }}</span>
                        <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $statusUi[$w['view']]['badge'] }}">
                            {{ $statusUi[$w['view']]['label'] }}
                        </span>
                    </div>
                </li>
            @empty
                <li class="py-8 text-center text-sm text-slate-400">All assigned tasks are approved. Nice work.</li>
            @endforelse

            @if ($unassigned > 0)
                <li class="flex flex-wrap items-center justify-between gap-3 py-4">
                    <div class="flex min-w-0 items-start gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border-2 border-dashed border-slate-200 text-slate-300">?</div>
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Not yet assigned</p>
                            <p class="mt-0.5 text-xs text-slate-400">{{ $unassigned }} hours are still unplanned. Ask your supervisor to assign them so they can be credited.</p>
                            @if (count($virtual))
                                <p class="mt-1 text-xs font-medium {{ end($virtual)['eta']->gt($deadline) ? 'text-rose-600' : 'text-emerald-600' }}">
                                    If assigned right after your current tasks, credited about {{ end($virtual)['eta']->format('M j') }}
                                </p>
                            @endif
                        </div>
                    </div>
                    <span class="whitespace-nowrap rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-600">Waiting on company</span>
                </li>
            @endif
        </ul>

        @if ($finished->isNotEmpty())
            <details class="mt-2 border-t border-slate-100 pt-4">
                <summary class="cursor-pointer text-xs font-semibold text-slate-500 hover:text-slate-700">{{ $finished->count() }} approved weeks &middot; {{ $credited }} hours credited</summary>
                <ul class="mt-3 space-y-2">
                    @foreach ($finished as $w)
                        <li class="flex items-center justify-between gap-3 text-xs">
                            <span class="flex items-center gap-2 text-slate-600">
                                <span class="flex h-4 w-4 items-center justify-center rounded-full bg-emerald-500 text-white">
                                    <svg class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['check'] }}" /></svg>
                                </span>
                                Week {{ $w['no'] }} &middot; {{ $w['title'] }}
                            </span>
                            <span class="text-slate-400">Approved {{ $w['approvedAt']?->format('M j') }}</span>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </section>

    {{-- ============================================================
         6. CATCH-UP PLAN (only when at risk)
         ============================================================ --}}
    @if ($isAtRisk)
        <section id="catch-up" x-data="catchUp" class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @if (! empty($catchup))
                <div class="mb-5 rounded-xl border px-4 py-3 text-sm {{ $catchup->status === 'accepted' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : ($catchup->status === 'declined' ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-amber-200 bg-amber-50 text-amber-800') }}">
                    @if ($catchup->status === 'accepted')
                        Your supervisor agreed to your catch-up plan. Your task dates were rearranged{{ $catchup->response ? ': “' . $catchup->response . '”' : '.' }}
                    @elseif ($catchup->status === 'declined')
                        Your supervisor did not agree to your last plan{{ $catchup->response ? ': “' . $catchup->response . '”' : '.' }} You can choose another below.
                    @else
                        Your plan was sent to your company supervisor. Your task dates change once they agree.
                    @endif
                </div>
            @endif
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg text-slate-900">Catch-up plan</h2>
                    <p class="mt-1 text-xs text-slate-400">
                        Ways to hand in the {{ $toDo }} hours of tasks you still owe before {{ $deadline->format('M j') }}. Each plan includes a 10% buffer for missed days and about {{ $reviewLag }} days for approval.
                    </p>
                </div>
                <p class="text-xs text-slate-500">
                    Needed: <span class="font-semibold text-slate-800">{{ ceil($needed) }} h/week</span>
                    &middot; Forecast: <span class="font-semibold text-slate-800">{{ round($pace) }} h/week</span>
                </p>
            </div>

            <div class="mt-5 grid gap-4 md:grid-cols-3">
                @foreach ($plans as $p)
                    <button type="button" @disabled(! $p['feasible'])
                            @click="selected = '{{ $p['key'] }}'"
                            :class="selected === '{{ $p['key'] }}' ? 'border-blue-600 bg-blue-50/60 ring-2 ring-blue-600/20' : 'border-slate-200 hover:bg-slate-50'"
                            class="flex flex-col rounded-2xl border p-5 text-left transition disabled:cursor-not-allowed disabled:opacity-50">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-slate-900">{{ $p['title'] }}</p>
                            @if ($p['key'] === $recommended)
                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">Recommended</span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-slate-500">{{ $p['blurb'] }}</p>

                        <dl class="mt-4 space-y-1.5 text-xs">
                            <div class="flex justify-between gap-3"><dt class="text-slate-400">Schedule</dt><dd class="text-right font-semibold text-slate-800">{{ $p['schedule'] }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-400">Per week</dt><dd class="font-semibold text-slate-800">{{ $p['weekly'] }} h</dd></div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-400">Credited by</dt>
                                <dd class="font-semibold {{ $p['feasible'] && $p['finish']->lte($deadline) ? 'text-emerald-600' : 'text-rose-600' }}">
                                    @if ($p['feasible'])
                                        {{ $p['finish']->format('M j') }}{{ $p['daysEarly'] ? ' (' . $p['daysEarly'] . ' d early)' : '' }}
                                    @else
                                        Not realistic
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </button>
                @endforeach
            </div>

            {{-- How the tasks are rearranged under the chosen plan --}}
            <div x-show="plan" x-cloak class="mt-6 rounded-2xl border border-slate-200">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 p-5">
                    <div>
                        <h3 class="text-base text-slate-900">Your rearranged tasks</h3>
                        <p class="mt-1 text-xs text-slate-400">
                            With <span class="font-semibold text-slate-600" x-text="plan ? plan.title : ''"></span>
                            (<span x-text="plan ? plan.pattern : ''"></span>). Quickest credit first, so revisions and overdue work go to the front.
                        </p>
                    </div>
                    <div class="text-right text-xs text-slate-500">
                        <p>Last task credited about <span class="font-semibold text-slate-800" x-text="plan ? plan.finish : ''"></span></p>
                        <p class="mt-0.5" :class="plan && plan.onTime === plan.total ? 'text-emerald-600' : 'text-rose-600'">
                            <span x-text="plan ? plan.onTime : 0"></span> of <span x-text="plan ? plan.total : 0"></span> tasks credited before the deadline
                        </p>
                    </div>
                </div>

                <template x-if="plan && plan.waiting.length">
                    <ul class="border-b border-slate-100 bg-slate-50/60 px-5 py-3 text-xs text-slate-500">
                        <template x-for="w in plan.waiting" :key="w.label">
                            <li class="flex flex-wrap justify-between gap-2">
                                <span><span class="font-semibold text-slate-700" x-text="w.label"></span> &middot; <span x-text="w.title"></span> <span class="text-slate-400">(already handed in, no change)</span></span>
                                <span>Credited about <span x-text="w.credit"></span></span>
                            </li>
                        </template>
                    </ul>
                </template>

                <ol class="divide-y divide-slate-100">
                    <template x-for="r in (plan ? plan.rows : [])" :key="r.n">
                        <li class="px-5 py-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-blue-600 text-xs font-semibold text-white" x-text="r.n"></span>
                                    <div class="min-w-0">
                                        <p class="text-sm text-slate-900">
                                            <span class="font-semibold" x-text="r.label"></span>
                                            <span class="text-slate-500"> &middot; <span x-text="r.title"></span></span>
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            <template x-if="r.assign">
                                                <span>Needs your supervisor to assign it by <span class="font-semibold text-slate-700" x-text="r.start"></span>. </span>
                                            </template>
                                            <template x-if="!r.assign">
                                                <span>Work on it <span class="font-semibold text-slate-700" x-text="r.start"></span> to <span class="font-semibold text-slate-700" x-text="r.finish"></span>.</span>
                                            </template>
                                            <span x-show="r.due" class="text-slate-400">
                                                Due <span x-text="r.due"></span>
                                                <span x-show="r.lateDays > 0" class="font-medium text-rose-600">(<span x-text="r.lateDays"></span> day<span x-show="r.lateDays > 1">s</span> after)</span>
                                            </span>
                                        </p>
                                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600" x-text="r.viewLabel"></span>
                                            <span x-show="r.release" class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700">Needs your supervisor to release it early</span>
                                            <span x-show="r.late" class="rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-semibold text-rose-700">Credited after the deadline</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-right text-xs">
                                    <p class="text-slate-500">Credited about <span class="font-semibold text-slate-800" x-text="r.credit"></span></p>
                                    <p class="mt-0.5 text-[11px]"
                                       :class="r.shift > 0 ? 'font-medium text-emerald-600' : (r.shift < 0 ? 'font-medium text-rose-600' : 'text-slate-400')"
                                       x-text="r.shift > 0 ? r.shift + ' day' + (r.shift > 1 ? 's' : '') + ' earlier than before (was ' + r.before + ')'
                                             : (r.shift < 0 ? Math.abs(r.shift) + ' day' + (Math.abs(r.shift) > 1 ? 's' : '') + ' later than before (was ' + r.before + ')'
                                             : 'Same as before')"></p>
                                </div>
                            </div>

                            {{-- Timeline from today to the deadline --}}
                            <div class="relative mt-3 h-1.5 rounded-full bg-slate-100 sm:ml-10">
                                <span class="absolute top-0 h-full rounded-full" :class="barClass(r.view)" :style="`left: ${r.left}%; width: ${r.width}%`"></span>
                                <span class="absolute -top-1 h-3.5 w-px bg-rose-400" :style="`left: ${plan.deadlinePct}%`" title="Program deadline"></span>
                            </div>
                        </li>
                    </template>
                </ol>

                <p class="border-t border-slate-100 px-5 py-3 text-[11px] text-slate-400">
                    The bar runs from today to the program deadline (red line). Dates include about {{ $reviewLag }} days for your supervisor to approve each task.
                </p>
            </div>

            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-5">
                <p class="text-xs" :class="sent ? 'text-emerald-600' : 'text-slate-400'"
                   x-text="sent ? 'Plan sent. Your coordinator and company supervisor will review it.' : 'Extra-long days and weekend duty may need approval from your company supervisor and OJT coordinator.'"></p>

                <button type="button" @click="send()" :disabled="!selected || sent || sending"
                        class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-40">
                    Send plan for approval
                </button>
            </div>
        </section>
    @endif

    {{-- ============================================================
         7. MILESTONES + REQUIREMENTS + FEEDBACK
         ============================================================ --}}
    @php
        // state: done | current | upcoming
        $facts ??= ['requirementsDone' => 0, 'requirementsAll' => 0, 'started' => null, 'midterm' => 'none'];
        $reqComplete = $facts['requirementsAll'] > 0 && $facts['requirementsDone'] >= $facts['requirementsAll'];
        $milestones = [
            ['title' => 'Pre-deployment requirements', 'note' => $reqComplete ? 'All submitted and approved' : $facts['requirementsDone'] . ' of ' . $facts['requirementsAll'] . ' approved', 'state' => $reqComplete ? 'done' : 'current'],
            ['title' => 'Start of OJT',                'note' => $facts['started'] ? 'Started ' . $facts['started'] : 'Waiting for placement', 'state' => $facts['started'] ? 'done' : 'upcoming'],
            ['title' => 'Mid-term evaluation',         'note' => ['done' => 'Completed', 'review' => 'Under review', 'none' => 'Not yet evaluated'][$facts['midterm']], 'state' => $facts['midterm'] === 'done' ? 'done' : ($facts['started'] ? 'current' : 'upcoming')],
            ['title' => '400-hour checkpoint',         'note' => max(0, 400 - $credited) . ' verified hours to go', 'state' => $credited >= 400 ? 'done' : 'upcoming'],
            ['title' => 'Final narrative report',      'note' => 'Opens at 450 verified hours', 'state' => $credited >= 450 ? 'current' : 'upcoming'],
            ['title' => 'Completion and certificate',  'note' => $paceFinish ? 'Estimated ' . $paceFinish->format('M j, Y') : 'Waiting for new tasks', 'state' => $remaining === 0 ? 'done' : 'upcoming'],
        ];

        $compliance ??= [];
        $scores ??= [];
    @endphp

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">

        {{-- Milestones --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg text-slate-900">Milestones</h2>

            <ol class="mt-6">
                @foreach ($milestones as $m)
                    <li class="relative flex gap-4 pb-6 last:pb-0">
                        @unless ($loop->last)
                            <span class="absolute left-[15px] top-8 h-full w-px {{ $m['state'] === 'done' ? 'bg-emerald-200' : 'bg-slate-200' }}"></span>
                        @endunless

                        @if ($m['state'] === 'done')
                            <span class="z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="{{ $icons['check'] }}" />
                                </svg>
                            </span>
                        @elseif ($m['state'] === 'current')
                            <span class="z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full border-2 border-blue-600 bg-blue-50">
                                <span class="h-2.5 w-2.5 rounded-full bg-blue-600"></span>
                            </span>
                        @else
                            <span class="z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full border-2 border-slate-200 bg-white"></span>
                        @endif

                        <div class="pt-0.5">
                            <p class="text-sm font-semibold {{ $m['state'] === 'upcoming' ? 'text-slate-400' : 'text-slate-900' }}">{{ $m['title'] }}</p>
                            <p class="mt-0.5 text-xs {{ $m['state'] === 'current' ? 'font-medium text-blue-600' : 'text-slate-400' }}">{{ $m['note'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="space-y-6">

            {{-- Requirements compliance --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg text-slate-900">Requirements</h2>

                <ul class="mt-5 space-y-4">
                    @foreach ($compliance as $c)
                        <li>
                            <div class="mb-2 flex justify-between text-xs">
                                <span class="text-slate-500">{{ $c['label'] }}</span>
                                <span class="font-semibold text-slate-800">{{ $c['done'] }}/{{ $c['total'] }}</span>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full {{ $c['bar'] }}" style="width: {{ round(($c['done'] / $c['total']) * 100) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Supervisor evaluation --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-lg text-slate-900">Supervisor feedback</h2>
                    </div>
                    <p class="text-2xl font-semibold text-blue-600">{{ number_format((float) collect($scores)->avg('score'), 1) }}<span class="text-xs font-normal text-slate-400"> / 5</span></p>
                </div>

                <ul class="mt-5 grid grid-cols-2 gap-4">
                    @foreach ($scores as $s)
                        <li class="rounded-xl bg-slate-50 p-3.5">
                            <p class="text-[11px] text-slate-400">{{ $s['label'] }}</p>
                            <p class="mt-1 text-lg font-semibold text-slate-900">{{ number_format($s['score'], 1) }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>

    {{-- ============================================================
         8. ALPINE (catch-up plan selection)
         ============================================================ --}}
    @if ($isAtRisk)
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('catchUp', () => ({
                    selected: @json($recommended),
                    schedules: @json($schedules),
                    sent: false,
                    sending: false,
                    get plan() {
                        return this.schedules[this.selected] || null;
                    },
                    barClass(view) {
                        return {
                            revision: 'bg-amber-400', overdue: 'bg-rose-500', in_progress: 'bg-blue-600',
                            upcoming: 'bg-blue-300', unassigned: 'bg-slate-300',
                        }[view] || 'bg-blue-400';
                    },
                    async send() {
                        if (!this.selected) return;
                        this.sending = true;
                        try {
                            // Set $catchUpUrl in your controller to save the request; without it this only updates the UI.
                            const url = @json($catchUpUrl ?? null);
                            if (url) {
                                const res = await fetch(url, {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '',
                                    },
                                    body: JSON.stringify({ plan: this.selected, schedule: this.plan?.pattern ?? null, finish: this.plan?.finish ?? null }),
                                });
                                if (!res.ok) throw new Error('Request failed');
                            }
                            this.sent = true;
                        } catch (e) {
                            if (! e.cancelled) alert('Could not send the plan. Please try again.');
                        } finally {
                            this.sending = false;
                        }
                    },
                }));
            });
        </script>
    @endif
</x-layouts.app>
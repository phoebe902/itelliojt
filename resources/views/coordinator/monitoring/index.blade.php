@php
    $icons = [
        'eye'     => 'M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
        'clock'   => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'document'=> 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
        'chevron' => 'M8.25 4.5l7.5 7.5-7.5 7.5',
    ];

    $isFaculty = auth()->user()->role === \App\Enums\UserRole::FacultySupervisor;
    $readOnly  = in_array(auth()->user()->role, [\App\Enums\UserRole::FacultySupervisor, \App\Enums\UserRole::Administrator], true);
    $showRoute = $isFaculty ? 'faculty.students.show' : 'students.show';
    $filters = ['' => 'All'] + collect(\App\Enums\RiskLevel::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all();

    $weekDelta = $lastWeekHours > 0 ? round(($weekHours - $lastWeekHours) / $lastWeekHours * 100, 1) : null;

    $monitorStats = [
        ['icon' => 'eye',      'tone' => 'bg-blue-50 text-blue-600',       'value' => $counts->sum(),            'label' => 'Active trainees',  'note' => 'Currently placed'],
        ['icon' => 'clock',    'tone' => 'bg-emerald-50 text-emerald-600', 'value' => number_format($weekHours), 'label' => 'Hours this week',  'note' => $weekDelta === null ? 'No data for last week' : ($weekDelta >= 0 ? '+' : '') . $weekDelta . '% from last week'],
        ['icon' => 'document', 'tone' => 'bg-amber-50 text-amber-600',     'value' => $unverified,               'label' => 'Unverified logs',  'note' => $inactive . ' with no log in 7 days'],
        ['icon' => 'eye',      'tone' => 'bg-rose-50 text-rose-600',       'value' => $counts['high'] ?? 0,      'label' => 'High-risk students', 'note' => 'Require intervention'],
    ];
@endphp

<x-layouts.app title="Monitoring">

    {{-- Header --}}
    <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Live progress</p>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Monitoring</h1>
        <x-monitoring-switch active="students" />
    </div>

    @if (session('status'))
        <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    {{-- Stat cards --}}
    <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($monitorStats as $stat)
            <div class="flex items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <p class="text-xs text-slate-500">{{ $stat['label'] }}</p>
                    <p class="mt-2 text-2xl font-medium text-slate-900">{{ $stat['value'] }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">{{ $stat['note'] }}</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $stat['tone'] }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                        <path d="{{ $icons[$stat['icon']] }}" />
                    </svg>
                </span>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-[1fr_340px]">

        {{-- Training progress --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="border-b border-slate-100 p-6">
                <h2 class="text-lg text-slate-900">Training progress</h2>

                <nav class="mt-4 flex flex-wrap gap-1">
                    @foreach ($filters as $value => $label)
                        <a href="{{ route('monitoring.index', array_filter(['risk' => $value])) }}"
                           @class([
                               'rounded-lg px-4 py-2 text-xs font-semibold transition',
                               'bg-blue-50 text-blue-700' => ($risk?->value ?? '') === $value,
                               'text-slate-500 hover:bg-slate-50 hover:text-slate-800' => ($risk?->value ?? '') !== $value,
                           ])>{{ $label }}</a>
                    @endforeach
                </nav>
            </header>

            <ul class="divide-y divide-slate-100">
                @forelse ($students as $s)
                    @php
                        $needsAttention = $s->risk_level !== \App\Enums\RiskLevel::OnTrack;
                        $last = $s->last_log ? \Illuminate\Support\Carbon::parse($s->last_log) : null;
                    @endphp
                    <li class="flex gap-4 px-6 py-5 transition hover:bg-slate-50/70">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $s->risk_level->avatar() }}">{{ $s->initials }}</span>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <a href="{{ route($showRoute, $s) }}" class="text-sm font-semibold text-slate-900 hover:text-blue-700">{{ $s->full_name }}</a>
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ $s->company->name }} &middot; attendance {{ $s->attendance_rate }}% (14 days)
                                        &middot; last log
                                        @if ($last)
                                            <span @class(['font-semibold text-rose-600' => $last->lt(today()->subDays(7))])>{{ $last->diffForHumans() }}</span>
                                        @else
                                            <span class="text-slate-500">never</span>
                                        @endif
                                        @if ($s->unverified_logs) &middot; {{ $s->unverified_logs }} unverified @endif
                                    </p>
                                    @if ($s->snapshot && count($s->snapshot->reasons ?? []))
                                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                            @foreach (array_slice($s->snapshot->reasons, 0, 2) as $reason)
                                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-medium text-slate-600" title="{{ $reason['detail'] }}">{{ $reason['label'] }}</span>
                                            @endforeach
                                            @if ($s->trend && $s->trend['direction'] !== 'same')
                                                <span class="rounded-full px-2.5 py-0.5 text-[10px] font-semibold {{ $s->trend['direction'] === 'better' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                                    {{ $s->trend['direction'] === 'better' ? 'Improving' : 'Getting worse' }}
                                                </span>
                                            @endif
                                            @if ($s->plan_status)
                                                <a href="{{ route('plans.index', ['tab' => $s->plan_status === 'pending' ? 'pending' : 'active']) }}" class="rounded-full bg-violet-50 px-2.5 py-0.5 text-[10px] font-semibold text-violet-700">
                                                    {{ $s->plan_status === 'pending' ? 'Plan waiting for approval' : 'Action plan in progress' }}
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                @if ($readOnly)
                                    <span class="whitespace-nowrap rounded-full px-3 py-1 text-[11px] font-semibold {{ $s->risk_level->badge() }}">{{ $s->risk_level->label() }}</span>
                                @else
                                    <form method="POST" action="{{ route('monitoring.risk', $s) }}">
                                        @csrf @method('PATCH')
                                        <select name="risk_level" onchange="this.form.submit()" aria-label="Risk level for {{ $s->full_name }}"
                                                class="rounded-full border-0 px-3 py-1 text-[11px] font-semibold focus:ring-2 focus:ring-blue-500/30 {{ $s->risk_level->badge() }}">
                                            @foreach (\App\Enums\RiskLevel::cases() as $level)
                                                <option value="{{ $level->value }}" @selected($s->risk_level === $level)>{{ $level->label() }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                @endif
                            </div>

                            <div class="mt-3 flex items-center gap-5">
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full {{ $needsAttention ? 'bg-amber-500' : 'bg-blue-600' }}" style="width: {{ $s->progress }}%"></div>
                                </div>
                                <span class="w-24 text-right text-xs font-semibold text-slate-700">{{ $s->rendered_hours }} / {{ $s->required_hours }}h</span>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="px-6 py-16 text-center text-sm text-slate-400">No students match this filter.</li>
                @endforelse
            </ul>

            @if ($students->hasPages())
                <div class="border-t border-slate-100 px-6 py-4">{{ $students->links() }}</div>
            @endif
        </section>

        {{-- Early intervention --}}
        <aside class="self-start rounded-2xl bg-slate-900 p-6 text-white shadow-xl shadow-slate-900/20">
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-300">Early intervention</p>
            <h2 class="mt-3 text-2xl font-semibold">{{ $interventionCount }} {{ \Illuminate\Support\Str::plural('student', $interventionCount) }} {{ $interventionCount === 1 ? 'needs' : 'need' }} attention</h2>
            <p class="mt-3 text-sm leading-relaxed text-slate-400">
                Based on the risk level set for each student and how recently they logged attendance.
            </p>

            <ul class="mt-5 space-y-3">
                @forelse ($interventions as $i)
                    <li>
                        <a href="{{ route($showRoute, $i['student']) }}" class="flex items-center gap-3 rounded-2xl bg-slate-800 p-3.5 transition hover:bg-slate-700">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-950 text-xs font-bold text-rose-300">{{ $i['student']->initials }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold">{{ $i['student']->full_name }}</p>
                                <p class="text-xs text-slate-400">{{ $i['reason'] }}</p>
                            </div>
                            <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="{{ $icons['chevron'] }}" />
                        </svg>
                        </a>
                    </li>
                @empty
                    <li class="rounded-2xl bg-slate-800 p-4 text-sm text-slate-400">Everyone is on track.</li>
                @endforelse
            </ul>
        </aside>
    </div>
</x-layouts.app>

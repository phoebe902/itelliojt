@php
    $state = ['awaiting' => ['Waiting for start date', 'bg-amber-50 text-amber-700'], 'scheduled' => ['Starts ' . $placement?->start_date?->format('M j'), 'bg-blue-50 text-blue-700'], 'open' => ['Logs open', 'bg-emerald-50 text-emerald-700']][$startState];
    $evalStatus = ! $evaluation || $evaluation->status === \App\Enums\EvaluationStatus::Pending
        ? ($intern->hasCompletedHours() ? 'Ready to evaluate' : 'Opens after ' . $hours['required'] . ' hours')
        : ($evaluation->isSigned() ? 'Submitted and signed' : 'Submitted');
@endphp

<x-layouts.app :title="$intern->full_name">
    <a href="{{ route('supervisor.starts.index') }}" class="text-xs font-semibold text-slate-400 hover:text-blue-700">&larr; Your interns</a>

    <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-center gap-5">
            <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-50 text-lg font-semibold text-blue-700">{{ $intern->initials }}</span>
            <div>
                <h1 class="text-2xl font-normal tracking-tight text-slate-900">{{ $intern->full_name }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $intern->student_number }}@if ($intern->program) · {{ $intern->program->code }}@endif</p>
                <span class="mt-2 inline-block rounded-full px-3 py-1 text-[11px] font-semibold {{ $state[1] }}">{{ $state[0] }}</span>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('supervisor.attendance.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm hover:bg-slate-50">Verify attendance</a>
            <a href="{{ route('supervisor.assigntasks.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm hover:bg-slate-50">Assign tasks</a>
            <a href="{{ route('supervisor.evaluations.index') }}" class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">Evaluate</a>
        </div>
    </div>

    <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-[2fr_1fr]">
        <div class="space-y-6">
            {{-- Hours --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-end justify-between">
                    <h2 class="text-lg text-slate-900">OJT hours</h2>
                    <p class="text-sm text-slate-500"><span class="text-2xl font-semibold text-slate-900">{{ $hours['rendered'] }}</span> of {{ $hours['required'] }} h</p>
                </div>
                <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-blue-600" style="width: {{ $hours['pct'] }}%"></div></div>
                <p class="mt-2 text-xs text-slate-400">{{ $hours['pct'] }}% done · {{ $hours['left'] }} hours to go</p>

                <dl class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @foreach ([['Verified days', $attendance['days']], ['Waiting for you', $attendance['waiting']], ['Late arrivals', $attendance['late']], ['Flagged', $attendance['flagged']]] as [$label, $value])
                        <div class="rounded-xl bg-slate-50 p-4"><dt class="text-[11px] text-slate-400">{{ $label }}</dt><dd class="mt-1 text-2xl font-semibold text-slate-900">{{ $value }}</dd></div>
                    @endforeach
                </dl>
            </section>

            {{-- Recent attendance --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="border-b border-slate-100 p-6"><h2 class="text-lg text-slate-900">Recent attendance</h2></header>
                <table class="w-full text-left">
                    <thead><tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400"><th class="px-6 py-3">Date</th><th class="px-6 py-3">In</th><th class="px-6 py-3">Out</th><th class="px-6 py-3">Hours</th><th class="px-6 py-3">Status</th></tr></thead>
                    <tbody class="divide-y divide-slate-100 text-sm text-slate-600">
                        @forelse ($attendance['recent'] as $log)
                            <tr>
                                <td class="px-6 py-3">{{ $log->log_date->format('D, M j') }}</td>
                                <td class="px-6 py-3">{{ $log->time_in ? \Illuminate\Support\Carbon::parse($log->time_in)->format('g:i A') : '—' }}</td>
                                <td class="px-6 py-3">{{ $log->time_out ? \Illuminate\Support\Carbon::parse($log->time_out)->format('g:i A') : '—' }}</td>
                                <td class="px-6 py-3">{{ $log->hours }}</td>
                                <td class="px-6 py-3">
                                    @if ($log->is_flagged) <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700">Flagged</span>
                                    @elseif ($log->verified_at) <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Verified</span>
                                    @else <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-500">{{ $log->time_out ? 'To verify' : 'On duty' }}</span> @endif
                                    @if ($log->status === 'late') <span class="ml-1 text-[11px] text-amber-600">late</span> @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-slate-400">No attendance logged yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>

        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg text-slate-900">Intern details</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    @foreach ([
                        ['Student number', $intern->student_number],
                        ['Program', $intern->program ? $intern->program->code . ' — ' . $intern->program->name : '—'],
                        ['College', $intern->program?->college?->name ?? '—'],
                        ['School email', $account?->email ?? '—'],
                        ['Faculty supervisor', $intern->faculty?->full_name ?? 'Not assigned'],
                        ['Placement', $placement ? ucfirst($placement->status) . ($placement->start_date ? ' · starts ' . $placement->start_date->format('M j, Y') : '') : '—'],
                    ] as [$label, $value])
                        <div class="flex justify-between gap-4"><dt class="text-slate-400">{{ $label }}</dt><dd class="text-right font-medium text-slate-700">{{ $value }}</dd></div>
                    @endforeach
                </dl>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg text-slate-900">Weekly tasks</h2>
                @if ($taskTotal)
                    <ul class="mt-3 space-y-2 text-sm text-slate-600">
                        @foreach ($tasks as $status => $n)
                            <li class="flex justify-between"><span>{{ ucwords(str_replace('_', ' ', $status)) }}</span><span class="font-semibold text-slate-900">{{ $n }}</span></li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-3 text-sm text-slate-400">No tasks assigned yet.</p>
                @endif
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg text-slate-900">Evaluation</h2>
                <p class="mt-2 text-sm text-slate-600">{{ $evalStatus }}</p>
            </section>
        </div>
    </div>
</x-layouts.app>

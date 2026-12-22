@php
    $k      = $data['kpis'];
    $pct    = fn ($n, $d) => $d > 0 ? (int) round($n / $d * 100) : 0;
    $card   = 'rounded-2xl border border-slate-200 bg-white p-6 shadow-sm';
    $select = 'rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20';
    $tone   = fn ($v) => $v >= 70 ? 'text-emerald-600' : ($v >= 40 ? 'text-amber-600' : 'text-rose-600');
    $query  = array_filter(['weeks' => $weeks, 'program' => $programId]);
@endphp

<x-layouts.app title="Analytics">

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Program insights</p>
            <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Analytics</h1>
        </div>

        <div class="flex flex-wrap items-center gap-3 print:hidden">
            <form method="GET" action="{{ route('analytics.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="program" onchange="this.form.submit()" class="{{ $select }}" aria-label="Program">
                    <option value="">All programs</option>
                    @foreach ($programs as $p)
                        <option value="{{ $p->id }}" @selected($programId === $p->id)>{{ $p->code }} · {{ $p->name }}</option>
                    @endforeach
                </select>
                <select name="weeks" onchange="this.form.submit()" class="{{ $select }}" aria-label="Period">
                    @foreach ($periods as $w)
                        <option value="{{ $w }}" @selected($weeks === $w)>Last {{ $w }} weeks</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('analytics.export', $query) }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 shadow-sm hover:bg-slate-50">Export CSV</a>
            <button type="button" onclick="window.print()" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 shadow-sm hover:bg-slate-50">Print</button>
        </div>
    </div>

    @if ($data['empty'])
        <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
            <p class="text-base font-semibold text-slate-900">No students to analyze yet</p>
            <p class="mt-1 text-sm text-slate-500">Once students are on the list{{ $programId ? ' for this program' : '' }}, their progress and risk will appear here.</p>
        </div>
    @else

    {{-- Key figures --}}
    <div class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-5">
        @foreach ([
            ['Interns', $k['total'], $k['completed'] . ' completed', 'text-slate-900'],
            ['On track', $pct($k['onTrack'], $k['total']) . '%', $k['onTrack'] . ' of ' . $k['total'] . ' interns', 'text-emerald-600'],
            ['Need attention', $k['atRisk'], $k['high'] . ' high risk', $k['high'] > 0 ? 'text-rose-600' : 'text-amber-600'],
            ['Average progress', $k['avgProgress'] . '%', 'of required hours', 'text-slate-900'],
            ['Average evaluation', $k['avgEval'] !== null ? number_format($k['avgEval'], 1) . ' / 5' : '—', $pct($k['placed'], $k['total']) . '% placed in companies', 'text-slate-900'],
        ] as [$label, $value, $sub, $color])
            <div class="{{ $card }}">
                <p class="text-xs text-slate-400">{{ $label }}</p>
                <p class="mt-2 text-2xl font-semibold {{ $color }}">{{ $value }}</p>
                <p class="mt-1 text-[11px] text-slate-400">{{ $sub }}</p>
            </div>
        @endforeach
    </div>

    {{-- Risk over time + why --}}
    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[1.6fr_1fr]">
        <section class="{{ $card }}">
            <h2 class="text-lg text-slate-900">Risk over time</h2>

            <div class="mt-6 flex h-52 items-end gap-2">
                @foreach ($data['riskTrend']['points'] as $pt)
                    @php $max = $data['riskTrend']['max']; @endphp
                    <div class="flex h-full flex-1 flex-col justify-end" title="{{ $pt['label'] }}: {{ $pt['on_track'] }} on track, {{ $pt['medium'] }} medium, {{ $pt['high'] }} high">
                        <div class="flex flex-col justify-end overflow-hidden rounded-t-md" style="height: {{ $pt['total'] / $max * 100 }}%">
                            <div class="bg-rose-500" style="flex: {{ $pt['high'] }}"></div>
                            <div class="bg-amber-400" style="flex: {{ $pt['medium'] }}"></div>
                            <div class="bg-emerald-500" style="flex: {{ $pt['on_track'] }}"></div>
                        </div>
                        <span class="mt-2 text-center text-[10px] {{ $loop->last ? 'font-semibold text-slate-700' : 'text-slate-400' }}">{{ $pt['label'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 flex items-center gap-5 text-[11px] text-slate-500">
                <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-emerald-500"></span>On track</span>
                <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-amber-400"></span>Medium risk</span>
                <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-rose-500"></span>High risk</span>
            </div>
        </section>

        <section class="{{ $card }}">
            <h2 class="text-lg text-slate-900">Why interns are at risk</h2>

            <ul class="mt-6 space-y-4">
                @forelse ($data['reasons']['rows'] as $r)
                    <li>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-700">{{ $r['label'] }}</span>
                            <span class="text-xs font-semibold text-slate-500">{{ $r['count'] }} · {{ $r['pct'] }}%</span>
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-rose-400" style="width: {{ $r['pct'] }}%"></div></div>
                    </li>
                @empty
                    <li class="py-8 text-center text-sm text-slate-400">{{ $data['reasons']['atRisk'] ? 'No reasons recorded yet. They appear after the next risk refresh.' : 'Nobody is at risk right now.' }}</li>
                @endforelse
            </ul>
        </section>
    </div>

    {{-- Hours + progress --}}
    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[1.6fr_1fr]">
        <section class="{{ $card }}">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg text-slate-900">Hours rendered per week</h2>
                    <p class="mt-1 text-xs text-slate-400">Expected {{ number_format($data['hours']['expected']) }} h a week from {{ $k['placed'] }} placed {{ \Illuminate\Support\Str::plural('intern', $k['placed']) }}</p>
                </div>
            </div>
            @php $hmax = max($data['hours']['max'], $data['hours']['expected']); @endphp
            <div class="relative mt-6 flex h-44 items-end gap-2">
                <div class="pointer-events-none absolute inset-x-0 border-t border-dashed border-slate-300" style="bottom: {{ $data['hours']['expected'] / $hmax * 100 }}%"></div>
                @foreach ($data['hours']['points'] as $pt)
                    <div class="flex h-full flex-1 flex-col justify-end" title="{{ $pt['label'] }}: {{ $pt['hours'] }} h ({{ $pt['pct'] }}% of expected)">
                        <div class="rounded-t-md {{ $loop->last ? 'bg-blue-500' : 'bg-blue-200' }}" style="height: {{ max(1, $pt['hours'] / $hmax * 100) }}%"></div>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex gap-2">
                @foreach ($data['hours']['points'] as $pt)
                    <span class="flex-1 text-center text-[10px] text-slate-400">{{ $pt['label'] }}</span>
                @endforeach
            </div>
            <p class="mt-3 text-[11px] text-slate-400">The dashed line is the expected weekly total.</p>
        </section>

        <section class="{{ $card }}">
            <h2 class="text-lg text-slate-900">Progress spread</h2>
            <ul class="mt-6 space-y-3">
                @foreach ($data['progress']['rows'] as $label => $n)
                    <li class="flex items-center gap-3">
                        <span class="w-14 shrink-0 text-xs text-slate-500">{{ $label }}</span>
                        <div class="h-3 flex-1 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-blue-500" style="width: {{ $n / $data['progress']['max'] * 100 }}%"></div></div>
                        <span class="w-6 text-right text-xs font-semibold text-slate-600">{{ $n }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    {{-- By program --}}
    <section class="mt-6 {{ $card }}">
        <h2 class="text-lg text-slate-900">By program</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="text-[11px] uppercase tracking-wide text-slate-400">
                    <tr>
                        <th class="py-2 pr-4 font-medium">Program</th><th class="px-3 py-2 text-right font-medium">Interns</th><th class="px-3 py-2 font-medium">Average progress</th>
                        <th class="px-3 py-2 text-right font-medium">On track</th><th class="px-3 py-2 text-right font-medium">High risk</th><th class="px-3 py-2 text-right font-medium">Placed</th><th class="py-2 pl-3 text-right font-medium">Avg. evaluation</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($data['programs'] as $row)
                        <tr>
                            <td class="py-3 pr-4"><p class="font-semibold text-slate-800">{{ $row['code'] }}</p><p class="text-[11px] text-slate-400">{{ $row['name'] }}</p></td>
                            <td class="px-3 py-3 text-right text-slate-700">{{ $row['students'] }}</td>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-2"><div class="h-2 w-28 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-blue-500" style="width: {{ $row['progress'] }}%"></div></div><span class="text-xs font-semibold text-slate-600">{{ $row['progress'] }}%</span></div>
                            </td>
                            <td class="px-3 py-3 text-right font-semibold {{ $tone($row['onTrack']) }}">{{ $row['onTrack'] }}%</td>
                            <td class="px-3 py-3 text-right {{ $row['high'] ? 'font-semibold text-rose-600' : 'text-slate-400' }}">{{ $row['high'] }}</td>
                            <td class="px-3 py-3 text-right text-slate-700">{{ $row['placed'] }}%</td>
                            <td class="py-3 pl-3 text-right text-slate-700">{{ $row['eval'] !== null ? number_format($row['eval'], 1) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Evaluations + action plans --}}
    @php $ev = $data['evaluations']; $pl = $data['plans']; @endphp
    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[1.6fr_1fr]">
        <section class="{{ $card }}">
            <h2 class="text-lg text-slate-900">Evaluation results</h2>

            @if ($ev['criteria'])
                <ul class="mt-6 space-y-4">
                    @foreach ($ev['criteria'] as $c)
                        <li class="flex items-center gap-4">
                            <span class="w-40 shrink-0 text-xs text-slate-500">{{ $c['label'] }}</span>
                            <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full {{ $c['avg'] < 3 ? 'bg-rose-400' : ($c['avg'] < 4 ? 'bg-amber-400' : 'bg-emerald-500') }}" style="width: {{ $c['avg'] / 5 * 100 }}%"></div>
                            </div>
                            <span class="w-10 text-right text-xs font-semibold text-slate-600">{{ number_format($c['avg'], 1) }}</span>
                        </li>
                    @endforeach
                </ul>
                @if ($ev['weakest'] && $ev['strongest'] && $ev['weakest']['label'] !== $ev['strongest']['label'])
                    <p class="mt-5 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600">
                        Strongest: <span class="font-semibold">{{ $ev['strongest']['label'] }}</span> ({{ number_format($ev['strongest']['avg'], 1) }}).
                        Weakest: <span class="font-semibold">{{ $ev['weakest']['label'] }}</span> ({{ number_format($ev['weakest']['avg'], 1) }}), a good topic for coaching.
                    </p>
                @endif
            @else
                <p class="py-10 text-center text-sm text-slate-400">No submitted evaluations yet.</p>
            @endif

            <div class="mt-6 grid grid-cols-2 gap-3 border-t border-slate-100 pt-5 text-center sm:grid-cols-4">
                <div><p class="text-xl font-semibold text-slate-900">{{ $ev['waiting'] }}</p><p class="text-[11px] text-slate-400">Awaiting supervisor</p></div>
                <div><p class="text-xl font-semibold text-slate-900">{{ $ev['toReview'] }}</p><p class="text-[11px] text-slate-400">Awaiting review</p></div>
                <div><p class="text-xl font-semibold text-slate-900">{{ $ev['reviewed'] }}</p><p class="text-[11px] text-slate-400">Reviewed</p></div>
                @foreach ($ev['terms'] as $t)
                    <div><p class="text-xl font-semibold text-slate-900">{{ number_format($t['avg'], 1) }}</p><p class="text-[11px] text-slate-400">{{ $t['label'] }} average</p></div>
                @endforeach
            </div>
        </section>

        <section class="{{ $card }}">
            <h2 class="text-lg text-slate-900">Do action plans help?</h2>

            @if ($pl['total'])
                <p class="mt-6 text-5xl font-semibold tracking-tight text-slate-900">{{ $pl['rate'] !== null ? $pl['rate'] . '%' : '—' }}</p>
                <p class="mt-1 text-xs text-slate-400">of finished plans helped the intern improve</p>
                <dl class="mt-6 space-y-2 text-sm">
                    @foreach ([['Helped', $pl['helped'], 'bg-emerald-500'], ['Did not help', $pl['notHelped'], 'bg-rose-400'], ['Still running', $pl['open'], 'bg-blue-400'], ['Abandoned', $pl['abandoned'], 'bg-slate-300'], ['Declined', $pl['declined'], 'bg-slate-200']] as [$label, $n, $dot])
                        <div class="flex items-center justify-between"><dt class="flex items-center gap-2 text-slate-500"><span class="h-2 w-2 rounded-full {{ $dot }}"></span>{{ $label }}</dt><dd class="font-semibold text-slate-800">{{ $n }}</dd></div>
                    @endforeach
                </dl>
            @else
                <p class="py-10 text-center text-sm text-slate-400">No action plans in this period.</p>
            @endif
        </section>
    </div>

    {{-- Compliance + companies --}}
    @php $rq = $data['compliance']['requirements']; $tk = $data['compliance']['tasks']; @endphp
    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="{{ $card }}">
            <h2 class="text-lg text-slate-900">Requirements and weekly tasks</h2>
            <div class="mt-6 space-y-6">
                @foreach ([
                    ['Requirement documents', $rq['rate'], [['Approved', $rq['approved']], ['Waiting for review', $rq['waiting']], ['Rejected', $rq['rejected']]]],
                    ['Weekly tasks', $tk['rate'], [['Approved', $tk['approved']], ['Waiting for review', $tk['waiting']], ['Sent back', $tk['revision']], ['Overdue', $tk['overdue']]]],
                ] as [$title, $rate, $lines])
                    <div>
                        <div class="flex items-center justify-between"><p class="text-sm font-semibold text-slate-800">{{ $title }}</p><span class="text-xs font-semibold text-slate-500">{{ $rate !== null ? $rate . '% approved' : 'No data yet' }}</span></div>
                        <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-emerald-500" style="width: {{ $rate ?? 0 }}%"></div></div>
                        <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-[11px] text-slate-500">
                            @foreach ($lines as [$l, $n]) <span>{{ $l }}: <span class="font-semibold text-slate-700">{{ $n }}</span></span> @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="{{ $card }}">
            <h2 class="text-lg text-slate-900">Partner companies</h2>
            <ul class="mt-4 divide-y divide-slate-100">
                @forelse ($data['companies'] as $c)
                    <li class="flex items-center gap-4 py-3">
                        <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-slate-800">{{ $c['name'] }}</p><p class="text-[11px] text-slate-400">{{ $c['interns'] }} {{ \Illuminate\Support\Str::plural('intern', $c['interns']) }} · {{ $c['progress'] }}% average progress</p></div>
                        <span class="text-sm font-semibold text-slate-700">{{ $c['eval'] !== null ? number_format($c['eval'], 1) . ' / 5' : '—' }}</span>
                    </li>
                @empty
                    <li class="py-8 text-center text-sm text-slate-400">Nobody is placed yet.</li>
                @endforelse
            </ul>
        </section>
    </div>

    {{-- Needs attention --}}
    <section class="mt-6 {{ $card }}">
        <h2 class="text-lg text-slate-900">Who needs help first</h2>
        <ul class="mt-4 divide-y divide-slate-100">
            @forelse ($data['attention'] as $row)
                @php $s = $row['student']; @endphp
                <li class="flex flex-wrap items-center gap-4 py-3">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('students.show', $s) }}" class="text-sm font-semibold text-slate-800 hover:text-blue-700">{{ $s->full_name }}</a>
                        <p class="text-[11px] text-slate-400">{{ $s->program?->code ?? 'No program' }} · {{ $s->company?->name ?? 'Not placed' }}</p>
                    </div>
                    <p class="max-w-xs text-xs text-slate-500">{{ $row['reason'] ?? 'No reason recorded yet' }}</p>
                    <span class="text-xs font-semibold text-slate-600">{{ $row['progress'] }}% done</span>
                    <span class="rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-600">Risk score {{ $row['score'] ?? '—' }}</span>
                </li>
            @empty
                <li class="py-8 text-center text-sm text-slate-400">Nobody is at high risk. Good news.</li>
            @endforelse
        </ul>
    </section>

    @endif
    @include('analytics._accuracy')
</x-layouts.app>

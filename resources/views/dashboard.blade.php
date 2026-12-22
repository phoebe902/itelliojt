@php
    $icons = [
        'users'    => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
        'building' => 'M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21',
        'alert'    => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z',
        'check'    => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'clock'    => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'document' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
    ];

    // Tailwind needs full class names, so these are written out literally
    $tones = [
        'users'    => 'bg-blue-50 text-blue-600',
        'building' => 'bg-violet-50 text-violet-600',
        'alert'    => 'bg-rose-50 text-rose-500',
        'check'    => 'bg-emerald-50 text-emerald-600',
        'clock'    => 'bg-amber-50 text-amber-600',
        'document' => 'bg-sky-50 text-sky-600',
    ];
    $badge = [
        'good' => 'bg-emerald-50 text-emerald-700', 'warn' => 'bg-amber-50 text-amber-700', 'bad' => 'bg-rose-50 text-rose-700',
        'info' => 'bg-blue-50 text-blue-700', 'neutral' => 'bg-slate-100 text-slate-500',
    ];
    $dotTone = [
        'good' => 'bg-emerald-500', 'warn' => 'bg-amber-400', 'bad' => 'bg-rose-500', 'info' => 'bg-blue-500', 'neutral' => 'bg-slate-300',
    ];
    $actionTone = [
        'info'    => 'border-blue-200 bg-blue-50',
        'live'    => 'border-emerald-200 bg-emerald-50',
        'good'    => 'border-slate-200 bg-white',
        'neutral' => 'border-slate-200 bg-white',
    ];

    $stats     = $ui['stats'] ?? [];
    $attention = $ui['attention'] ?? [];
    $side      = $ui['side'] ?? null;
    $blocks    = $ui['blocks'] ?? [];

    $charts = collect($charts ?? [])->values();

    // Charts flagged 'half' go two to a row, after the main rows
    $halfTiles = $charts->filter(fn ($c) => ! empty($c['half']))->values();
    $charts    = $charts->reject(fn ($c) => ! empty($c['half']))->values();

    // Interns get a tighter layout so the page sits in proportion with the side nav
    $compact = $role === \App\Enums\UserRole::Student;

    // ---- Arrange the page: pictures first, words last ----
    // Visual tiles = charts + ring / bars / timeline blocks. Wide charts (lines, columns, grids) get two thirds of a row,
    // everything else a third, and each row is filled so nothing is left hanging.
    $allBlocks = collect(array_filter(array_merge($side ? [$side] : [], $blocks)));
    $isVisual  = fn ($b) => in_array($b['type'], ['ring', 'bars'], true);
    $wideTiles = $charts->filter(fn ($c) => in_array($c['type'], ['line', 'trend', 'columns', 'grid'], true))->map(fn ($c) => ['kind' => 'chart', 'data' => $c])->values();
    $thinTiles = $charts->reject(fn ($c) => in_array($c['type'], ['line', 'trend', 'columns', 'grid'], true))->map(fn ($c) => ['kind' => 'chart', 'data' => $c])
        ->concat($allBlocks->filter($isVisual)->map(fn ($b) => ['kind' => 'block', 'data' => $b]))->values();

    $rows = [];
    while ($wideTiles->isNotEmpty() || $thinTiles->isNotEmpty()) {
        $row = [];
        if ($wideTiles->isNotEmpty()) {
            $row[] = [$wideTiles->shift(), 2];
            if ($thinTiles->isNotEmpty()) {
                $row[] = [$thinTiles->shift(), 1];
            } else {
                $row[0][1] = 3;
            }
        } else {
            $take = min(3, $thinTiles->count());
            $span = [1 => 3, 2 => 3, 3 => 1][$take];
            for ($i = 0; $i < $take; $i++) {
                $row[] = [$thinTiles->shift(), $take === 2 ? ($i === 0 ? 2 : 1) : $span];
            }
        }
        $rows[] = $row;
    }

    $detailRows = [];
    $current    = [];
    $used       = 0;
    foreach ($allBlocks->reject($isVisual)->values() as $b) {
        if (isset($b['rows'])) {
            $b['rows'] = array_slice($b['rows'], 0, 5);   // a short glance, the full list is one click away
        }
        $w = max(1, min(3, (int) ($b['span'] ?? ($b['type'] === 'table' ? 2 : 1))));
        if ($used + $w > 3) {
            $detailRows[] = $current;
            $current = [];
            $used = 0;
        }
        $current[] = [$b, $w];
        $used += $w;
    }
    if ($current) {
        $detailRows[] = $current;
    }
    // a row that adds up to less than three columns gives the spare room to its last card
    foreach ($detailRows as $r => $cards) {
        $sum = array_sum(array_column($cards, 1));
        if ($sum < 3) {
            $detailRows[$r][count($cards) - 1][1] += 3 - $sum;
        }
    }
@endphp

<x-layouts.app title="Overview">

    {{-- 1. Greeting --}}
    <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">
            {{ now()->format('l, F j') }} &middot; {{ $role->label() }}@if ($college) &middot; {{ $college }}@endif
        </p>
        <h1 class="mt-1 {{ $compact ? 'text-xl' : 'text-2xl' }} font-medium tracking-tight text-slate-900">{{ $greeting }}, {{ $name }}.</h1>
    </div>

    {{-- Intern only: today's main action, beside the company card --}}
    @if (isset($ui['action']))
        @php $act = $ui['action']; $co = $ui['company']; @endphp
        <div class="{{ $compact ? 'mt-4' : 'mt-6' }} grid grid-cols-1 gap-3 xl:grid-cols-3">
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border p-4 shadow-sm xl:col-span-2 {{ $actionTone[$act['tone']] ?? $actionTone['neutral'] }}">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Today</p>
                    <p class="mt-0.5 text-base font-semibold text-slate-900">{{ $act['title'] }}</p>
                    <p class="mt-0.5 text-sm text-slate-500">{{ $act['detail'] }}</p>
                </div>
                @if ($act['href'])
                    <a href="{{ $act['href'] }}" class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">{{ $act['button'] }}</a>
                @endif
            </div>

            <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $tones['building'] }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['building'] }}" /></svg>
                </div>
                <div class="min-w-0">
                    <p class="text-sm text-slate-500">Assigned company</p>
                    @if ($co['assigned'])
                        <p class="truncate text-base font-semibold leading-tight text-slate-900">{{ $co['name'] }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ collect([$co['industry'], $co['city'], $co['work_mode'] ? ucfirst($co['work_mode']) : null])->filter()->implode(' · ') }}
                        </p>
                        @if ($co['supervisor'])<p class="mt-0.5 text-xs text-slate-500">Supervisor: {{ $co['supervisor'] }}</p>@endif
                    @else
                        <p class="text-sm font-medium text-slate-700">Not assigned yet</p>
                        <p class="mt-0.5 text-xs text-slate-500">Your coordinator will assign you to a company.</p>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Intern only: are they on track? At-risk interns get a button to their action plan --}}
    @if (! empty($ui['standing']))
        @php $st = $ui['standing']; $atRisk = $st['state'] === 'at_risk'; @endphp
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-2xl border p-3 shadow-sm {{ $atRisk ? 'border-amber-200 bg-amber-50' : 'border-emerald-200 bg-emerald-50' }}">
            <div class="flex items-center gap-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-white {{ $atRisk ? 'bg-amber-500' : 'bg-emerald-500' }}">
                    @if ($atRisk)
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v3.75m0 3.75h.008M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" /></svg>
                    @else
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 12.75l6 6 9-13.5" /></svg>
                    @endif
                </span>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide {{ $atRisk ? 'text-amber-700' : 'text-emerald-700' }}">Your OJT status</p>
                    <p class="text-base font-semibold {{ $atRisk ? 'text-amber-900' : 'text-emerald-900' }}">{{ $atRisk ? 'At risk' : 'On track' }}@if ($atRisk && $st['label'] !== 'At risk') <span class="text-sm font-medium">({{ $st['label'] }})</span>@endif</p>
                    <p class="mt-0.5 text-sm {{ $atRisk ? 'text-amber-800' : 'text-emerald-800' }}">{{ $st['detail'] }}</p>
                </div>
            </div>
            @if ($atRisk && $st['href'])
                <a href="{{ $st['href'] }}" class="rounded-xl bg-white px-4 py-2 text-sm font-semibold text-amber-700 shadow-sm transition hover:bg-amber-100">{{ $st['button'] }}</a>
            @endif
        </div>
    @endif

    {{-- 2. KPI row (each card opens the page behind it) --}}
    <div class="{{ $compact ? 'mt-4 gap-3' : 'mt-6 gap-4' }} grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $s)
            @php $tag = ($s['href'] ?? null) ? 'a' : 'div'; @endphp
            <{{ $tag }} @if ($tag === 'a') href="{{ $s['href'] }}" @endif
                class="flex items-center {{ $compact ? 'gap-3 p-3' : 'gap-4 p-4' }} rounded-2xl border border-slate-200 bg-white shadow-sm {{ $tag === 'a' ? 'transition hover:border-blue-300 hover:shadow-md' : '' }}">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $tones[$s['icon']] }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons[$s['icon']] }}" /></svg>
                </div>
                <div class="min-w-0">
                    <p class="text-sm text-slate-500">{{ $s['label'] }}</p>
                    <p class="truncate {{ $compact ? 'text-xl' : 'text-2xl' }} font-semibold leading-tight text-slate-900">{{ $s['value'] }}</p>
                    @if ($s['note'])
                        <p @class(['mt-0.5 text-xs', 'text-emerald-600' => $s['good'], 'text-rose-500' => ! $s['good']])>{{ $s['note'] }}</p>
                    @endif
                </div>
            </{{ $tag }}>
        @endforeach
    </div>

    {{-- 3. Pictures: charts and gauges, arranged in full rows --}}
    @foreach ($rows as $row)
        <div class="{{ $compact ? 'mt-4 gap-4' : 'mt-5 gap-5' }} grid grid-cols-1 items-stretch xl:grid-cols-3">
            @foreach ($row as [$tile, $span])
                @if ($tile['kind'] === 'chart')
                    @include('dashboard._chart', ['chart' => ['span' => $span] + $tile['data']])
                @else
                    @include('dashboard._block', ['block' => ['span' => $span] + $tile['data']])
                @endif
            @endforeach
        </div>
    @endforeach

    {{-- Half-width charts, two per row --}}
    @foreach ($halfTiles->chunk(2) as $pair)
        <div class="{{ $compact ? 'mt-4 gap-4' : 'mt-5 gap-5' }} grid grid-cols-1 items-stretch xl:grid-cols-2">
            @foreach ($pair as $half)
                @include('dashboard._chart', ['chart' => ['span' => $pair->count() === 1 ? 3 : 1] + $half])
            @endforeach
        </div>
    @endforeach

    {{-- 4. Details: short lists and tables, last --}}
    @if ($detailRows)
        <p class="{{ $compact ? 'mt-6' : 'mt-8' }} text-xs font-semibold uppercase tracking-wide text-slate-400">Details</p>
        @foreach ($detailRows as $cards)
            <div class="mt-3 grid grid-cols-1 items-stretch {{ $compact ? 'gap-4' : 'gap-5' }} xl:grid-cols-3">
                @foreach ($cards as [$block, $w])
                    @include('dashboard._block', ['block' => ['span' => $w] + $block])
                @endforeach
            </div>
        @endforeach
    @endif
</x-layouts.app>

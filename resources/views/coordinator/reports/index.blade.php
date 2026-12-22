@php
    $icons = [
        'document' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
        'building' => 'M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21',
        'clock'    => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'chart'    => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
        'eye'      => 'M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
        'check'    => 'M4.5 12.75l6 6 9-13.5',
        'download' => 'M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3',
        'chevron'  => 'M8.25 4.5l7.5 7.5-7.5 7.5',
    ];

    $canDownload = true;   // everyone who can open Reports can download them; the rows are already limited to the students they may see

    $cardStyle = [
        'student-progress' => ['tone' => 'bg-blue-50 text-blue-600',       'icon' => 'clock'],
        'placements'       => ['tone' => 'bg-emerald-50 text-emerald-600', 'icon' => 'building'],
        'requirements'     => ['tone' => 'bg-violet-50 text-violet-600',   'icon' => 'document'],
        'evaluations'      => ['tone' => 'bg-amber-50 text-amber-600',     'icon' => 'check'],
        'monitoring'       => ['tone' => 'bg-sky-50 text-sky-600',         'icon' => 'clock'],
        'attendance'       => ['tone' => 'bg-rose-50 text-rose-600',       'icon' => 'clock'],
        'completion'       => ['tone' => 'bg-teal-50 text-teal-600',       'icon' => 'check'],
    ];

    $snapStats = [
        ['value' => $snapshot['trainees'],                   'label' => 'Active trainees'],
        ['value' => $snapshot['companies'],                  'label' => 'Partner companies'],
        ['value' => $snapshot['compliance'] . '%',           'label' => 'Requirement compliance'],
        ['value' => $snapshot['rating'] ? number_format($snapshot['rating'], 1) : '—', 'label' => 'Avg. company rating'],
    ];
@endphp

<x-layouts.app title="Reports">

    {{-- Header --}}
    <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Program intelligence</p>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Reports</h1>
    </div>

    {{-- Program snapshot --}}
    <section class="mt-8 rounded-3xl bg-[linear-gradient(135deg,#1d5cff_0%,#3b3fe0_55%,#4a2fd0_100%)] p-8 text-white shadow-xl shadow-indigo-600/25">
        <div class="flex flex-wrap items-start justify-between gap-6">
            <div class="max-w-xl">
                <p class="text-xs font-semibold uppercase tracking-wide text-white/80">Program snapshot</p>
                <h2 class="mt-3 text-2xl font-semibold">OJT Program as of {{ now()->format('M j, Y') }}</h2>
                <p class="mt-3 text-sm leading-relaxed text-white/85">
                    {{ $snapshot['trainees'] }} active {{ \Illuminate\Support\Str::plural('trainee', $snapshot['trainees']) }} across
                    {{ $snapshot['companies'] }} partner {{ \Illuminate\Support\Str::plural('company', $snapshot['companies']) }}
                    with an overall requirement compliance rate of {{ $snapshot['compliance'] }}%.
                </p>
            </div>

            @if ($canDownload)
                <div class="flex flex-wrap gap-2">
                    @foreach (['csv' => 'CSV', 'xlsx' => 'Excel', 'pdf' => 'PDF'] as $fmt => $fl)
                        <a href="{{ route('reports.download', ['report' => $key, 'format' => $fmt] + $exportQuery) }}"
                           class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-semibold text-blue-600 transition hover:bg-blue-50">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['download'] }}" /></svg>
                            {{ $fl }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <dl class="mt-8 grid grid-cols-2 gap-6 border-t border-white/20 pt-7 md:grid-cols-4">
            @foreach ($snapStats as $s)
                <div>
                    <dt class="text-2xl font-semibold">{{ $s['value'] }}</dt>
                    <dd class="mt-1 text-xs text-white/75">{{ $s['label'] }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- Standard reports --}}
    <div class="mt-10">
        <h2 class="text-xl font-semibold text-slate-900">Standard reports</h2>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-4">
        @foreach ($reports as $slug => [$title, $description])
            @php $style = $cardStyle[$slug]; @endphp
            <article @class([
                'group flex flex-col rounded-2xl border bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg',
                'border-blue-300 ring-2 ring-blue-500/10' => $key === $slug,
                'border-slate-200' => $key !== $slug,
            ])>
                <a href="{{ route('reports.index', ['report' => $slug]) }}" class="flex flex-1 flex-col">
                    <div class="flex items-start justify-between">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl {{ $style['tone'] }}">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                <path d="{{ $icons[$style['icon']] }}" />
                            </svg>
                        </span>
                        <svg class="h-4 w-4 text-slate-300 transition group-hover:text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="{{ $icons['chevron'] }}" />
                    </svg>
                    </div>

                    <h3 class="mt-6 text-base font-semibold text-slate-900">{{ $title }}</h3>
                    <p class="mt-2 flex-1 text-sm leading-relaxed text-slate-500">{{ $description }}</p>
                </a>

                <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4">
                    <span class="text-xs text-slate-400">Live data</span>
                    @if ($canDownload)
                        <span class="inline-flex items-center gap-3 text-xs font-semibold">
                            @foreach (['csv' => 'CSV', 'xlsx' => 'Excel', 'pdf' => 'PDF'] as $fmt => $fl)
                                <a href="{{ route('reports.download', ['report' => $slug, 'format' => $fmt]) }}" class="text-blue-600 hover:text-blue-700">{{ $fl }}</a>
                            @endforeach
                        </span>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    <section class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <header class="border-b border-slate-100 px-6 py-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-slate-900">{{ $reports[$key][0] }}</h2>
                <p class="text-xs text-slate-400">
                    {{ $total }} {{ \Illuminate\Support\Str::plural('row', $total) }}
                    @if ($total !== $unfiltered) of {{ $unfiltered }} @endif
                    @if ($canDownload && $exportQuery) &middot; exports follow these filters @endif
                </p>
            </div>

            {{-- Search and filters --}}
            <form method="GET" action="{{ route('reports.index') }}" class="mt-4 flex flex-wrap items-end gap-3">
                <input type="hidden" name="report" value="{{ $key }}">
                <label class="block">
                    <span class="text-[11px] font-semibold text-slate-500">Search</span>
                    <input type="search" name="q" value="{{ $q }}" placeholder="Name, student no., company…"
                           class="mt-1 w-64 rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </label>

                @if ($filterLabel)
                    <label class="block">
                        <span class="text-[11px] font-semibold text-slate-500">{{ $filterLabel }}</span>
                        <select name="status" class="mt-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                            <option value="">All</option>
                            @foreach ($options as $opt)
                                <option value="{{ $opt }}" @selected($status === (string) $opt)>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif

                @if ($key === 'attendance')
                    <label class="block">
                        <span class="text-[11px] font-semibold text-slate-500">From</span>
                        <input type="date" name="from" value="{{ $from }}" class="mt-1 rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    </label>
                    <label class="block">
                        <span class="text-[11px] font-semibold text-slate-500">To</span>
                        <input type="date" name="to" value="{{ $to }}" class="mt-1 rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    </label>
                @endif

                <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Apply</button>
                @if ($exportQuery)
                    <a href="{{ route('reports.index', ['report' => $key]) }}" class="pb-2 text-xs text-slate-500 hover:text-slate-800">Reset</a>
                @endif
            </form>
        </header>

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    <tr>
                        @foreach ($headings as $heading)
                            <th class="whitespace-nowrap px-6 py-4">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr class="hover:bg-slate-50/70">
                            @foreach ($row as $cell)
                                <td class="whitespace-nowrap px-6 py-3 text-sm text-slate-600">{{ $cell === '' || $cell === null ? '—' : $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($headings) }}" class="px-6 py-16 text-center text-sm text-slate-400">{{ $exportQuery ? 'Nothing matches your search or filters.' : 'No data for this report yet.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($rows->hasPages())
            <div class="border-t border-slate-100 px-6 py-4">{{ $rows->links() }}</div>
        @endif
    </section>
</x-layouts.app>

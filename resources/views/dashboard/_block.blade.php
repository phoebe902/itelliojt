{{--
    One dashboard block. $block['type'] is list | table | bars | ring | timeline.
    Colours are written out in full so Tailwind keeps them.
--}}
@php
    $badge = [
        'good'    => 'bg-emerald-50 text-emerald-700',
        'warn'    => 'bg-amber-50 text-amber-700',
        'bad'     => 'bg-rose-50 text-rose-700',
        'info'    => 'bg-blue-50 text-blue-700',
        'neutral' => 'bg-slate-100 text-slate-500',
    ];
    $fill = ['good' => 'bg-emerald-500', 'warn' => 'bg-amber-400', 'bad' => 'bg-rose-500', 'info' => 'bg-blue-600'];
    $text = ['bad' => 'text-rose-600', 'warn' => 'text-amber-600', 'good' => 'text-emerald-600'];
    $span = match ($block['span'] ?? 1) { 3 => 'xl:col-span-3', 2 => 'xl:col-span-2', default => '' };
@endphp

<section class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white {{ ($compact ?? false) ? 'p-4' : 'p-5' }} shadow-sm {{ $span }} {{ $block['type'] === 'ring' ? 'justify-center' : '' }}">

    {{-- Header (every type except the ring has one) --}}
    @if ($block['type'] !== 'ring')
        <header class="flex items-start justify-between gap-3">
            <div>
                <h2 class="{{ ($compact ?? false) ? 'text-sm' : 'text-base' }} font-semibold text-slate-900">{{ $block['title'] }}</h2>
            </div>
            @if (! empty($block['more']) && $block['more'][1])
                <a href="{{ $block['more'][1] }}" class="whitespace-nowrap text-xs font-semibold text-blue-600 hover:text-blue-700">{{ $block['more'][0] }} &rarr;</a>
            @endif
        </header>
    @endif

    {{-- LIST: rows with a title, a note, a figure and a badge --}}
    @if ($block['type'] === 'list')
        <ul class="mt-4 flex flex-1 flex-col divide-y divide-slate-100">
            @forelse ($block['rows'] as $row)
                @php $tag = ! empty($row['href']) ? 'a' : 'div'; @endphp
                <li>
                    <{{ $tag }} @if ($tag === 'a') href="{{ $row['href'] }}" @endif class="flex items-center justify-between gap-3 {{ ($compact ?? false) ? 'py-2' : 'py-3' }} {{ $tag === 'a' ? 'rounded-lg transition hover:bg-slate-50' : '' }}">
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold text-slate-900">{{ $row['title'] }}</span>
                            @if (! empty($row['sub']))<span class="block truncate text-[11px] text-slate-400">{{ $row['sub'] }}</span>@endif
                        </span>
                        <span class="flex shrink-0 items-center gap-2">
                            @if (! empty($row['right']))<span class="text-xs text-slate-400">{{ $row['right'] }}</span>@endif
                            @if (! empty($row['badge']))
                                <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $badge[$row['badge']['tone']] ?? $badge['neutral'] }}">{{ $row['badge']['text'] }}</span>
                            @endif
                        </span>
                    </{{ $tag }}>
                </li>
            @empty
                <li class="flex flex-1 items-center justify-center py-12 text-center text-sm text-slate-400">{{ $block['empty'] }}</li>
            @endforelse
        </ul>

    {{-- TABLE: the whole row is a link --}}
    @elseif ($block['type'] === 'table')
        @if (! empty($block['rows']))
            <div class="-mx-2 mt-4 overflow-x-auto px-2">
                <table class="w-full text-left">
                    <thead class="border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            @foreach (($block['columns'] ?? []) as $col)
                                <th class="whitespace-nowrap px-3 py-3 first:pl-0">{{ $col }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($block['rows'] as $row)
                            <tr class="transition hover:bg-slate-50/70">
                                @foreach ($row['cells'] as $i => $cell)
                                    <td class="px-3 py-3 align-middle first:pl-0">
                                        @php $cellTag = $i === 0 && ! empty($row['href']) ? 'a' : 'div'; @endphp
                                        <{{ $cellTag }} @if ($cellTag === 'a') href="{{ $row['href'] }}" @endif class="block">
                                            @if (! empty($cell['badge']))
                                                <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $badge[$cell['badge']['tone']] ?? $badge['neutral'] }}">{{ $cell['badge']['text'] }}</span>
                                            @endif
                                            @if (($cell['text'] ?? '') !== '')
                                                <span @class([
                                                    'block text-sm',
                                                    'font-semibold text-slate-900' => $i === 0,
                                                    'text-slate-700'               => $i !== 0 && empty($cell['tone']),
                                                    ($text[$cell['tone'] ?? ''] ?? '') => ! empty($cell['tone']),
                                                ])>{{ $cell['text'] }}</span>
                                            @endif
                                            @if (isset($cell['bar']))
                                                <span class="mt-1 block h-1.5 w-24 overflow-hidden rounded-full bg-slate-100">
                                                    <span class="block h-1.5 rounded-full {{ $fill[$cell['tone'] ?? 'info'] ?? $fill['info'] }}" style="width: {{ max(0, min(100, (int) $cell['bar'])) }}%"></span>
                                                </span>
                                            @endif
                                            @if (! empty($cell['sub']))<span class="block truncate text-[11px] text-slate-400">{{ $cell['sub'] }}</span>@endif
                                        </{{ $cellTag }}>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="py-12 text-center text-sm text-slate-400">{{ $block['empty'] }}</p>
        @endif

    {{-- BARS: a label, a figure and a filled bar per row --}}
    @elseif ($block['type'] === 'bars')
        <ul class="mt-4 space-y-3">
            @forelse ($block['rows'] as $row)
                @php $rowTag = ! empty($row['href']) ? 'a' : 'div'; @endphp
                <li>
                    <{{ $rowTag }} @if ($rowTag === 'a') href="{{ $row['href'] }}" @endif class="block rounded-lg {{ $rowTag === 'a' ? 'transition hover:bg-slate-50' : '' }}">
                        <span class="flex items-baseline justify-between gap-3">
                            <span class="min-w-0 truncate text-sm font-semibold text-slate-900">{{ $row['label'] }}</span>
                            <span class="shrink-0 text-xs text-slate-500">{{ $row['value'] }}</span>
                        </span>
                        <span class="mt-1.5 block h-2 overflow-hidden rounded-full bg-slate-100">
                            <span class="block h-2 rounded-full {{ $fill[$row['tone'] ?? 'info'] ?? $fill['info'] }}" style="width: {{ max(0, min(100, (int) $row['pct'])) }}%"></span>
                        </span>
                        @if (! empty($row['sub']))<span class="mt-1 block text-[11px] text-slate-400">{{ $row['sub'] }}</span>@endif
                    </{{ $rowTag }}>
                </li>
            @empty
                <li class="py-12 text-center text-sm text-slate-400">{{ $block['empty'] }}</li>
            @endforelse
        </ul>

    {{-- RING: one big percentage --}}
    @elseif ($block['type'] === 'ring')
        @php
            $radius  = 80;
            $circ    = 2 * M_PI * $radius;
            $ringLen = $circ * max(0, min(100, $block['pct'])) / 100;
        @endphp
        <h2 class="{{ ($compact ?? false) ? 'text-sm' : 'text-base' }} font-semibold text-slate-900">{{ $block['title'] }}</h2>

        <div class="relative mx-auto mt-3 {{ ($compact ?? false) ? 'h-28 w-28' : 'h-32 w-32' }}">
            <svg viewBox="0 0 200 200" class="h-full w-full -rotate-90" role="img" aria-label="{{ $block['pct'] }}% {{ $block['label'] }}">
                <circle cx="100" cy="100" r="{{ $radius }}" fill="none" class="stroke-slate-100" stroke-width="18" />
                @if ($ringLen > 0)
                    <circle cx="100" cy="100" r="{{ $radius }}" fill="none" class="stroke-blue-600" stroke-width="18" stroke-linecap="round"
                            stroke-dasharray="{{ round($ringLen, 2) }} {{ round($circ - $ringLen, 2) }}" />
                @endif
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center">
                <span class="text-xl font-semibold text-slate-900">{{ $block['pct'] }}%</span>
                <span class="text-xs text-slate-400">{{ $block['label'] }}</span>
            </div>
        </div>
        <p class="mt-4 text-center text-sm text-slate-500">{{ $block['sub'] }}</p>
        @if (! empty($block['link']) && $block['link'][1])
            <a href="{{ $block['link'][1] }}" class="mt-3 block text-center text-sm font-semibold text-blue-600 hover:text-blue-700">{{ $block['link'][0] }}</a>
        @endif

    {{-- TIMELINE: done / current / still to do --}}
    @elseif ($block['type'] === 'timeline')
        <ol class="mt-5">
            @foreach ($block['items'] as $item)
                <li class="relative flex gap-3 {{ ($compact ?? false) ? 'pb-4' : 'pb-5' }} last:pb-0">
                    @unless ($loop->last)
                        <span class="absolute left-[9px] top-5 h-full w-px {{ $item['state'] === 'done' ? 'bg-emerald-300' : 'bg-slate-200' }}"></span>
                    @endunless
                    <span @class([
                        'relative mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2',
                        'border-emerald-500 bg-emerald-500 text-white' => $item['state'] === 'done',
                        'border-blue-600 bg-white'                     => $item['state'] === 'current',
                        'border-slate-200 bg-white'                    => $item['state'] === 'todo',
                    ])>
                        @if ($item['state'] === 'done')
                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 12.75l6 6 9-13.5" /></svg>
                        @elseif ($item['state'] === 'current')
                            <span class="h-2 w-2 rounded-full bg-blue-600"></span>
                        @endif
                    </span>
                    <span class="min-w-0">
                        <span @class([
                            'block text-sm',
                            'font-semibold text-slate-900' => $item['state'] !== 'todo',
                            'text-slate-400'               => $item['state'] === 'todo',
                        ])>{{ $item['label'] }}</span>
                        @if (! empty($item['sub']))<span class="block text-[11px] text-slate-400">{{ $item['sub'] }}</span>@endif
                    </span>
                </li>
            @endforeach
        </ol>
    @endif
</section>

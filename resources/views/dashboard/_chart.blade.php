{{-- One chart. Colours are inline so no CSS rebuild is needed. --}}
<section class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white {{ ($compact ?? false) ? 'p-4' : 'p-5' }} shadow-sm {{ [2 => 'xl:col-span-2', 3 => 'xl:col-span-3'][$chart['span']] ?? '' }}">
    <h2 class="{{ ($compact ?? false) ? 'text-sm' : 'text-base' }} font-semibold text-slate-900">{{ $chart['title'] }}</h2>
    {{-- Only the colour grids keep a note: without it their colours mean nothing --}}
    @if ($chart['type'] === 'grid')<p class="mt-1 text-xs text-slate-400">{{ $chart['hint'] }}</p>@endif

    @php
        $keys = match ($chart['type']) {
            'line'    => $chart['series'],
            'columns' => $chart['keys'],
            'split'   => collect($chart['rows'])->flatMap(fn ($r) => $r[1])->unique(0)->map(fn ($s) => [$s[0], $s[2]])->values()->all(),
            default   => [],
        };
    @endphp
    @if (count($keys) > 1)
        <p class="mt-2 text-xs text-slate-500" style="display:flex;flex-wrap:wrap;gap:12px">
            @foreach ($keys as $k)<span><span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:{{ $k[1] }}"></span> {{ $k[0] }}</span>@endforeach
        </p>
    @endif

    @if ($chart['type'] === 'line')
        @php
            $top  = $chart['max'] ?? max(1, ...array_merge(...array_column($chart['series'], 2)));
            $unit = $chart['unit'] ?? 'h';
            $step = 600 / max(1, count($chart['labels']) - 1);
            $H    = ($compact ?? false) ? 130 : 180;   // plot height in chart units
        @endphp
        <p class="mt-3 text-xs text-slate-400">{{ round($top) }}{{ $unit === '%' ? '' : ' ' }}{{ $unit }}</p>
        <svg viewBox="-5 -5 610 {{ $H + 10 }}" style="width:100%" role="img" aria-label="{{ $chart['title'] }}">
            <line x1="0" y1="{{ $H }}" x2="600" y2="{{ $H }}" stroke="#e2e8f0" />
            @foreach ($chart['series'] as [$name, $color, $values])
                <polyline fill="none" stroke="{{ $color }}" stroke-width="3" points="@foreach ($values as $i => $v){{ round($i * $step, 1) }},{{ round($H - $v / $top * $H, 1) }} @endforeach" />
                @foreach ($values as $i => $v)
                    <circle cx="{{ round($i * $step, 1) }}" cy="{{ round($H - $v / $top * $H, 1) }}" r="3.5" fill="{{ $color }}"><title>{{ $chart['labels'][$i] }}, {{ $name }}: {{ $v }}{{ $unit === '%' ? '' : ' ' }}{{ $unit }}</title></circle>
                @endforeach
            @endforeach
        </svg>
        @if (! empty($chart['all_labels']))
            <p class="flex justify-between gap-2 text-xs text-slate-400">@foreach ($chart['labels'] as $l)<span class="truncate">{{ $l }}</span>@endforeach</p>
        @else
            <p class="flex justify-between text-xs text-slate-400"><span>{{ $chart['labels'][0] }}</span><span>{{ end($chart['labels']) }}</span></p>
        @endif

    @elseif ($chart['type'] === 'trend')
        {{-- Several lines over the same weeks. Click a legend chip to hide or show a line; hover a week to read every value. --}}
        @php
            $series = $chart['series'];
            $labels = $chart['labels'];
            $n      = max(1, count($labels));
            $peak   = $series ? max(array_merge(...array_column($series, 2))) : 0;
            $max    = max(20, min(100, (int) (ceil($peak / 20) * 20)));
            $unit   = $chart['unit'] ?? '';
            $x      = fn ($i) => round(($i + 0.5) / $n * 100, 3);
            $y      = fn ($v) => round(100 - $v / $max * 100, 3);
        @endphp
        @if (! $series)
            <p class="py-12 text-center text-sm text-slate-400">Nothing to show yet.</p>
        @else
            <div x-data="{ off: [], hi: null }" class="mt-3 flex flex-1 flex-col">
                {{-- Legend: one chip per line, with its latest value --}}
                <div class="flex flex-wrap gap-2">
                    @foreach ($series as $k => [$name, $color, $values])
                        <button type="button"
                                @click="off.includes({{ $k }}) ? off = off.filter(i => i !== {{ $k }}) : off.push({{ $k }})"
                                :class="off.includes({{ $k }}) ? 'opacity-40' : ''"
                                class="flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50"
                                title="Click to hide or show {{ $name }}">
                            <span class="h-2.5 w-2.5 rounded-full" style="background:{{ $color }}"></span>
                            {{ $name }}
                            <span class="font-medium text-slate-400">{{ round(end($values)) }}{{ $unit }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="mt-4 flex flex-1">
                    {{-- Y axis --}}
                    <div class="relative w-10 shrink-0" style="min-height:{{ ($compact ?? false) ? 190 : 240 }}px">
                        @foreach ([0, 1, 2, 3, 4] as $t)
                            <span class="absolute right-2 -translate-y-1/2 text-xs text-slate-400" style="top:{{ $t * 25 }}%">{{ round($max - $max / 4 * $t) }}{{ $unit }}</span>
                        @endforeach
                    </div>

                    {{-- Plot --}}
                    <div class="relative flex-1" style="min-height:{{ ($compact ?? false) ? 190 : 240 }}px" @mouseleave="hi = null">
                        @foreach ([0, 1, 2, 3, 4] as $t)
                            <div class="absolute inset-x-0" style="top:{{ $t * 25 }}%;border-top:1px {{ $t === 4 ? 'solid #d3dbe6' : 'dashed #e2e8f0' }}"></div>
                        @endforeach

                        {{-- Vertical guide for the hovered week --}}
                        @foreach ($labels as $i => $l)
                            <div x-show="hi === {{ $i }}" x-cloak class="absolute inset-y-0 w-px bg-slate-300" style="left:{{ $x($i) }}%"></div>
                        @endforeach

                        {{-- The lines --}}
                        <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 h-full w-full overflow-visible" role="img" aria-label="{{ $chart['title'] }}">
                            @foreach ($series as $k => [$name, $color, $values])
                                <polyline x-show="! off.includes({{ $k }})" fill="none" stroke="{{ $color }}" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"
                                          points="@foreach ($values as $i => $v){{ $x($i) }},{{ $y($v) }} @endforeach" />
                            @endforeach
                        </svg>

                        {{-- Round dots (HTML, so they stay round however wide the chart is) --}}
                        @foreach ($series as $k => [$name, $color, $values])
                            @foreach ($values as $i => $v)
                                <span x-show="! off.includes({{ $k }})" class="absolute h-2.5 w-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white shadow-sm transition-transform"
                                      :class="hi === {{ $i }} ? 'scale-150' : ''"
                                      style="left:{{ $x($i) }}%;top:{{ $y($v) }}%;background:{{ $color }}"></span>
                            @endforeach
                        @endforeach

                        {{-- Hover columns: one per week --}}
                        <div class="absolute inset-0 flex">
                            @foreach ($labels as $i => $l)
                                <div class="flex-1" @mouseenter="hi = {{ $i }}"></div>
                            @endforeach
                        </div>

                        {{-- Tooltip --}}
                        @foreach ($labels as $i => $l)
                            @php $flip = $x($i) > 55; @endphp
                            <div x-show="hi === {{ $i }}" x-cloak class="pointer-events-none absolute top-2 z-10 min-w-40 rounded-xl border border-slate-200 bg-white p-3 shadow-lg"
                                 style="{{ $flip ? 'right:' . round(100 - $x($i), 3) . '%;margin-right:12px' : 'left:' . $x($i) . '%;margin-left:12px' }}">
                                <p class="text-xs font-semibold text-slate-900">Week of {{ $l }}</p>
                                <ul class="mt-1.5 space-y-1">
                                    @foreach ($series as $k => [$name, $color, $values])
                                        <li x-show="! off.includes({{ $k }})" class="flex items-center justify-between gap-4 text-xs text-slate-600">
                                            <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full" style="background:{{ $color }}"></span>{{ $name }}</span>
                                            <span class="font-semibold text-slate-900">{{ $values[$i] }}{{ $unit }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- X axis --}}
                <div class="mt-2 flex pl-10">
                    @foreach ($labels as $l)
                        <span class="flex-1 truncate text-center text-xs text-slate-400">{{ $l }}</span>
                    @endforeach
                </div>
            </div>
        @endif

    @elseif (empty($chart['rows']))
        <p class="py-12 text-center text-sm text-slate-400">Nothing to show yet.</p>

    @elseif ($chart['type'] === 'columns')
        @php
            $top    = max(1, ...array_merge(...array_column($chart['rows'], 1)));
            $single = count($chart['keys']) === 1;
        @endphp
        {{-- The plot grows with the tile (never under 220px); bars are capped in width so a few bars do not become slabs --}}
        <div class="mt-4 flex flex-1 flex-col">
            <div style="display:flex;gap:8px;flex:1;min-height:{{ ($compact ?? false) ? 160 : 220 }}px">
                @foreach ($chart['rows'] as [$label, $values])
                    <div style="flex:1;min-width:0;display:flex;flex-direction:column">
                        <div style="position:relative;flex:1;border-bottom:1px solid #d3dbe6">
                            <div style="position:absolute;inset:18px 0 0 0;display:flex;gap:3px;align-items:flex-end;justify-content:center">
                                @foreach ($values as $i => $v)
                                    @php $h = $v > 0 ? max(4, round($v / $top * 100, 1)) : 0; @endphp
                                    <div title="{{ $label }}, {{ $chart['keys'][$i][0] }}: {{ $v }}" style="position:relative;flex:1;max-width:44px;height:{{ $h }}%;background:{{ $chart['keys'][$i][1] }};border-radius:4px 4px 0 0">
                                        @if ($single || $v > 0)
                                            <span class="text-slate-500" style="position:absolute;bottom:100%;left:-8px;right:-8px;padding-bottom:2px;text-align:center;font-size:11px;line-height:1.2">{{ $v }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <p class="mt-1.5 truncate text-center text-xs text-slate-400" title="{{ $label }}">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
        </div>

    @elseif ($chart['type'] === 'split')
        <ul class="mt-4 max-h-72 space-y-4 overflow-y-auto pr-2">
            @foreach ($chart['rows'] as [$label, $segments])
                @php $sum = array_sum(array_column($segments, 1)); $max = max(1, $chart['max'] ?? $sum); @endphp
                <li>
                    <p class="flex justify-between gap-3 text-sm"><span class="truncate font-semibold text-slate-900">{{ $label }}</span><span class="text-xs text-slate-500">{{ $sum }}</span></p>
                    <div class="mt-1 overflow-hidden rounded-full bg-slate-100" style="display:flex;height:10px">
                        @foreach ($segments as [$name, $n, $color, $href])
                            @if ($n > 0)
                                <a @if ($href) href="{{ $href }}" @endif title="{{ $name }}: {{ $n }}" aria-label="{{ $label }}, {{ $name }}: {{ $n }}" style="display:block;width:{{ $n / $max * 100 }}%;background:{{ $color }}"></a>
                            @endif
                        @endforeach
                    </div>
                </li>
            @endforeach
        </ul>

    @else
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <tr class="text-slate-400"><th></th>@foreach ($chart['columns'] as $c)<th class="text-center font-medium">{{ $c }}</th>@endforeach</tr>
                @foreach ($chart['rows'] as [$name, $cells])
                    <tr>
                        <th class="whitespace-nowrap pr-3 font-medium text-slate-700">{{ $name }}</th>
                        @foreach ($cells as $cell)
                            <td style="padding:2px;text-align:center"><span title="{{ $cell[0] }}" aria-label="{{ $cell[0] }}" style="display:block;min-width:16px;height:20px;line-height:20px;border-radius:4px;background:{{ $cell[1] }}">{{ $cell[2] ?? '' }}</span></td>
                        @endforeach
                    </tr>
                @endforeach
            </table>
        </div>
    @endif
</section>

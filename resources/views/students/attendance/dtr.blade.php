@php
    $total = $dtr['undertime_minutes'];
    $typed = request('in_charge');   // keeps a changed name while moving between months
    $keep  = ($typed !== null && trim($typed) !== '') ? ['in_charge' => $typed] : [];
    $stateStyle = [
        'verified'   => 'bg-white',
        'unverified' => 'bg-amber-50',
        'flagged'    => 'bg-rose-50',
        'none'       => 'bg-white',
    ];
@endphp

<x-layouts.app title="Daily Time Record">

<div x-data="{
        supervisor: @js($supervisor),
        inCharge: @js($inCharge),
        base: @js(route('student.attendance.dtr', ['month' => $month->format('Y-m')])),
        get exportUrl() {
            const name = this.inCharge.trim();
            return this.base + (name ? '&in_charge=' + encodeURIComponent(name) : '');
        },
     }">

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('student.attendance.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">&larr; Attendance</a>
            <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Daily Time Record</h1>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <nav class="flex items-center gap-1 rounded-xl border border-slate-200 bg-white p-1 text-sm">
                <a href="{{ route('student.attendance.dtr.preview', ['month' => $prev] + $keep) }}" class="rounded-lg px-3 py-1.5 text-slate-500 hover:bg-slate-50" aria-label="Previous month">&larr;</a>
                <span class="px-2 font-semibold text-slate-800">{{ $month->format('F Y') }}</span>
                @if ($next)
                    <a href="{{ route('student.attendance.dtr.preview', ['month' => $next] + $keep) }}" class="rounded-lg px-3 py-1.5 text-slate-500 hover:bg-slate-50" aria-label="Next month">&rarr;</a>
                @else
                    <span class="rounded-lg px-3 py-1.5 text-slate-300">&rarr;</span>
                @endif
            </nav>

            @if ($verified > 0)
                <a :href="exportUrl"
                   href="{{ route('student.attendance.dtr', ['month' => $month->format('Y-m')] + $keep) }}"
                   class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700">Export PDF</a>
            @else
                <span class="cursor-not-allowed rounded-xl bg-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-400" title="Nothing is verified for this month yet">Export PDF</span>
            @endif
        </div>
    </div>

    {{-- Who signs "VERIFIED as to the prescribed office hours" --}}
    <div class="mt-6 rounded-xl border border-slate-200 bg-white px-5 py-4">
        <label class="block max-w-md">
            <span class="text-xs font-semibold text-slate-600">In Charge</span>
            <input type="text" x-model="inCharge" maxlength="120" placeholder="Full name"
                   class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        </label>
        <p class="mt-1 text-[11px] text-slate-400" x-show="supervisor && inCharge !== supervisor" x-cloak>
            <button type="button" @click="inCharge = supervisor" class="font-semibold text-blue-600 hover:underline">Reset to <span x-text="supervisor"></span></button>
        </p>
    </div>

    <div class="mt-6 rounded-xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-600">
        <p>
            <strong class="text-slate-900">{{ $verified }}</strong> {{ str('day')->plural($verified) }} verified by your supervisor.
            @if ($unverified)
                <strong class="text-amber-700">{{ $unverified }}</strong> {{ $unverified === 1 ? 'is' : 'are' }} not verified yet.
            @endif
        </p>
        <div class="mt-2 flex flex-wrap gap-4 text-[11px] text-slate-500">
            <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-slate-200 bg-white"></span>Verified</span>
            <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-amber-200 bg-amber-50"></span>Not verified</span>
            <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-rose-200 bg-rose-50"></span>Flagged</span>
        </div>
    </div>

    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-center text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th rowspan="2" class="border-b border-slate-100 px-3 py-2">Day</th>
                        <th colspan="2" class="border-b border-slate-100 px-3 py-2">A.M.</th>
                        <th colspan="2" class="border-b border-slate-100 px-3 py-2">P.M.</th>
                        <th colspan="2" class="border-b border-slate-100 px-3 py-2">Undertime</th>
                        <th rowspan="2" class="border-b border-slate-100 px-3 py-2">Entry</th>
                    </tr>
                    <tr class="text-[10px]">
                        <th class="px-3 py-1.5">Arrival</th><th class="px-3 py-1.5">Departure</th>
                        <th class="px-3 py-1.5">Arrival</th><th class="px-3 py-1.5">Departure</th>
                        <th class="px-3 py-1.5">Hours</th><th class="px-3 py-1.5">Minutes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($dtr['rows'] as $day => $row)
                        <tr class="{{ $stateStyle[$row['state']] }}">
                            <td class="px-3 py-2 font-semibold text-slate-800">{{ $day }}</td>
                            @if ($row['note'])
                                <td colspan="6" class="px-3 py-2 text-xs italic text-slate-400">{{ $row['note'] }}</td>
                                <td></td>
                            @else
                                @foreach ($row['cells'] as $cell)
                                    <td class="px-3 py-2 tabular-nums text-slate-700">{{ $cell }}</td>
                                @endforeach
                                <td class="px-3 py-2 tabular-nums text-slate-700">{{ $row['under'][0] }}</td>
                                <td class="px-3 py-2 tabular-nums text-slate-700">{{ $row['under'][1] }}</td>
                                <td class="px-3 py-2 text-[11px] font-semibold">
                                    @switch($row['state'])
                                        @case('verified') <span class="text-emerald-600">Verified{{ $row['rest'] ? ' · rest day' : '' }}</span> @break
                                        @case('unverified') <span class="text-amber-600">Not verified</span> @break
                                        @case('flagged') <span class="text-rose-600">Flagged</span> @break
                                    @endswitch
                                </td>
                            @endif
                        </tr>
                    @endforeach
                    <tr class="bg-slate-50/70 font-semibold text-slate-700">
                        <td colspan="5" class="px-3 py-2.5 text-right">Total undertime (verified days)</td>
                        <td class="px-3 py-2.5 tabular-nums">{{ $total ? intdiv($total, 60) : '' }}</td>
                        <td class="px-3 py-2.5 tabular-nums">{{ $total ? $total % 60 : '' }}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
</x-layouts.app>

{{-- Why a student is (or is not) a concern, for staff. Needs $riskInfo, $riskTrend, $plan --}}
@php
    $trendCls = ['better' => 'bg-emerald-50 text-emerald-700', 'same' => 'bg-slate-100 text-slate-600', 'worse' => 'bg-rose-50 text-rose-700'];
    $trendTxt = ['better' => 'Better than last week', 'same' => 'About the same as last week', 'worse' => 'Worse than last week'];
@endphp

<section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Risk analysis</h2>
        </div>
        @if ($riskTrend)
            <span class="rounded-full px-3 py-1 text-[11px] font-semibold {{ $trendCls[$riskTrend['direction']] }}"
                  title="Concern score {{ $riskTrend['delta'] > 0 ? '+' : '' }}{{ $riskTrend['delta'] }} since {{ $riskTrend['since']->format('M j') }}">{{ $trendTxt[$riskTrend['direction']] }}</span>
        @endif
    </div>

    @if (! $riskInfo)
        <p class="mt-5 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">Not enough data yet. The analysis needs an active placement with an end date.</p>
    @else
        @if (! empty($riskInfo['confidence']))
            @php $conf = ['high' => ['High confidence', 'bg-emerald-50 text-emerald-700'], 'medium' => ['Medium confidence', 'bg-amber-50 text-amber-700'], 'low' => ['Low confidence', 'bg-slate-100 text-slate-600']][$riskInfo['confidence']]; @endphp
            <div class="mt-4 flex flex-wrap items-center gap-2 text-[11px]">
                <span class="rounded-full px-2.5 py-1 font-semibold {{ $conf[1] }}">{{ $conf[0] }}</span>
                <span class="text-slate-400">based on {{ $riskInfo['logged_days'] }} logged {{ \Illuminate\Support\Str::plural('day', $riskInfo['logged_days']) }} in the last two weeks</span>
                @if (! empty($riskInfo['early_estimate']))
                    <span class="rounded-full bg-amber-50 px-2.5 py-1 font-semibold text-amber-700">Early estimate: very few logs so far</span>
                @endif
                @if (! empty($riskInfo['escalated']))
                    <span class="rounded-full bg-rose-50 px-2.5 py-1 font-semibold text-rose-700">Raised from {{ str_replace('_', ' ', $riskInfo['base_level']) }} because of the concerns below</span>
                @endif
            </div>
        @endif

        <div class="mt-5 flex items-center gap-4">
            <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full {{ $riskInfo['score'] >= 60 ? 'bg-rose-500' : ($riskInfo['score'] >= 30 ? 'bg-amber-500' : 'bg-emerald-500') }}" style="width: {{ max(3, $riskInfo['score']) }}%"></div>
            </div>
            <span class="w-24 text-right text-xs font-semibold text-slate-700">Concern {{ $riskInfo['score'] }} / 100</span>
        </div>

        <dl class="mt-5 grid grid-cols-1 gap-3 text-xs sm:grid-cols-3">
            <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-slate-400">At the current pace, finishes</dt>
                <dd class="mt-1 text-sm font-semibold {{ $riskInfo['projected_finish'] && $riskInfo['projected_finish']->gt($riskInfo['deadline']) ? 'text-rose-600' : 'text-slate-900' }}">
                    {{ $riskInfo['projected_finish']?->format('M j, Y') ?? 'Cannot tell yet' }}
                </dd>
                @if (! empty($riskInfo['finish_best']) || ! empty($riskInfo['finish_worst']))
                    <p class="mt-1 text-[10px] text-slate-400">Best case {{ $riskInfo['finish_best']?->format('M j') ?? '–' }} &middot; worst case {{ $riskInfo['finish_worst']?->format('M j') ?? 'not in sight' }}</p>
                @endif
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-slate-400">End date</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $riskInfo['deadline']->format('M j, Y') }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-slate-400">Hours short by the end date</dt>
                <dd class="mt-1 text-sm font-semibold {{ $riskInfo['hours_short'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ round($riskInfo['hours_short']) }} h</dd>
            </div>
        </dl>

        <ul class="mt-5 divide-y divide-slate-100">
            @forelse ($riskInfo['reasons'] as $r)
                <li class="flex gap-3 py-3">
                    <span class="mt-2 h-2 w-2 shrink-0 rounded-full {{ $r['weight'] >= 15 ? 'bg-rose-500' : 'bg-amber-400' }}"></span>
                    <div>
                        <p class="text-sm font-semibold text-slate-800">{{ $r['label'] }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $r['detail'] }}</p>
                    </div>
                </li>
            @empty
                <li class="py-5 text-center text-sm text-slate-400">No concerns found.</li>
            @endforelse
        </ul>
    @endif

    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4 text-xs">
        @if ($plan)
            <span class="text-slate-500">Action plan:
                <span class="font-semibold text-slate-800">{{ ['pending' => 'waiting for approval', 'active' => 'in progress', 'completed' => 'completed', 'closed' => 'ended without meeting every target', 'abandoned' => 'closed early', 'declined' => 'declined'][$plan->status] ?? $plan->status }}</span>
                @if ($plan->is_open) &middot; review {{ $plan->review_on->format('M j') }} @endif
            </span>
            @if (Route::has('plans.index'))
                <a href="{{ route('plans.index', ['tab' => $plan->is_open ? ($plan->status === 'pending' ? 'pending' : 'active') : 'closed']) }}" class="font-semibold text-blue-600 hover:text-blue-800">Open plans</a>
            @endif
        @else
            <span class="text-slate-400">No action plan yet.</span>
        @endif
    </div>
</section>

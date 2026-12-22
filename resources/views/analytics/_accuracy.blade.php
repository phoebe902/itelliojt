{{-- Needs $accuracy (App\Support\PredictionAccuracy::build()) --}}
@php
    $la = $accuracy['lookahead'];
    $rc = $accuracy['recovery'];
    $pl = $accuracy['plans'];
@endphp

<section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="text-base font-semibold text-slate-900">How accurate were we?</h2>
    <p class="mt-1 text-xs text-slate-500">The prediction checked against what really happened, so you can see whether to trust it.</p>

    <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-xl bg-slate-50 p-4">
            <p class="text-xs font-semibold text-slate-500">Flagged four weeks ahead</p>
            @if ($la['enough'])
                <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $la['caught'] ?? '–' }}<span class="text-sm font-normal text-slate-400">%</span></p>
                <p class="mt-1 text-[11px] text-slate-500">of interns who finished late were already flagged four weeks before the end date.
                    {{ $la['correct'] !== null ? $la['correct'] . '% of the interns we flagged really finished late.' : '' }}</p>
                <p class="mt-1 text-[11px] text-slate-400">Based on {{ $la['n'] }} finished interns.</p>
            @else
                <p class="mt-2 text-sm text-slate-500">Not enough finished interns yet ({{ $la['n'] }} of {{ \App\Support\PredictionAccuracy::MIN_FINISHED }} needed). This fills in as interns complete their OJT.</p>
            @endif
        </div>

        <div class="rounded-xl bg-slate-50 p-4">
            <p class="text-xs font-semibold text-slate-500">Flagged, then back on track</p>
            @if ($rc['flagged'])
                <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $rc['percent'] }}<span class="text-sm font-normal text-slate-400">%</span></p>
                <p class="mt-1 text-[11px] text-slate-500">{{ $rc['back'] }} of {{ $rc['flagged'] }} interns flagged two or more weeks ago are on track now.</p>
            @else
                <p class="mt-2 text-sm text-slate-500">No intern has been flagged for two weeks yet.</p>
            @endif
        </div>

        <div class="rounded-xl bg-slate-50 p-4">
            <p class="text-xs font-semibold text-slate-500">Did the plans help?</p>
            <ul class="mt-2 space-y-1 text-[12px] text-slate-600">
                <li>Action plans closed: <span class="font-semibold text-slate-900">{{ $pl['action_helped'] }}</span> of {{ $pl['action_total'] }} helped</li>
                <li>Catch-up plans: <span class="font-semibold text-slate-900">{{ $pl['catchup_agreed'] }}</span> of {{ $pl['catchup_sent'] }} agreed by the supervisor</li>
                <li>Of those agreed, <span class="font-semibold text-slate-900">{{ $pl['catchup_better'] }}</span> now rank better than before</li>
            </ul>
        </div>
    </div>
</section>

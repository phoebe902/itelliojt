@php
    $user      = auth()->user();
    $showRoute = $user->role === \App\Enums\UserRole::FacultySupervisor ? 'faculty.students.show' : 'students.show';
    $tabs      = ['pending' => 'Waiting for approval', 'active' => 'In progress', 'closed' => 'Finished'];
    $outcomes  = [
        'helped'     => ['Helped',      'bg-emerald-50 text-emerald-700'],
        'not_helped' => ['Little change', 'bg-amber-50 text-amber-700'],
        'abandoned'  => ['Closed early', 'bg-slate-100 text-slate-600'],
        'declined'   => ['Declined',    'bg-slate-100 text-slate-600'],
    ];
    $levelCls = ['on_track' => 'bg-emerald-50 text-emerald-700', 'medium' => 'bg-amber-50 text-amber-700', 'high' => 'bg-rose-50 text-rose-700'];
    $levelTxt = ['on_track' => 'On track', 'medium' => 'Medium', 'high' => 'High risk'];
@endphp

<x-layouts.app title="Action plans">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Early intervention</p>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Action plans</h1>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
        @endif

        <div class="mt-8 flex flex-wrap items-center justify-between gap-4">
            <div class="inline-flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('plans.index', ['tab' => $key] + $filters) }}"
                       class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === $key ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                        {{ $label }} <span class="rounded-full bg-slate-200/70 px-1.5 text-[10px] text-slate-600">{{ $counts[$key] }}</span>
                    </a>
                @endforeach
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-right shadow-sm">
                <p class="text-xs text-slate-400">Plans that helped</p>
                <p class="text-2xl font-semibold text-slate-900">{{ $helpedRate !== null ? $helpedRate . '%' : '—' }}<span class="text-sm font-normal text-slate-400"> {{ $helpedOf ? 'of ' . $helpedOf : '' }}</span></p>
            </div>
        </div>

        <form method="GET" action="{{ route('plans.index') }}" class="mt-4 flex flex-wrap items-center gap-2 text-sm">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search student" aria-label="Search student" class="w-64 rounded-xl border border-slate-200 bg-white px-4 py-2">
            <select name="risk" aria-label="Risk now" onchange="this.form.submit()" class="rounded-xl border border-slate-200 bg-white px-3 py-2">
                <option value="">All risk levels</option>
                @foreach ($levelTxt as $value => $label)<option value="{{ $value }}" @selected(($filters['risk'] ?? '') === $value)>{{ $label }}</option>@endforeach
            </select>
            @if ($colleges->isNotEmpty())
                <select name="college" aria-label="College" onchange="this.form.submit()" class="rounded-xl border border-slate-200 bg-white px-3 py-2">
                    <option value="">All colleges</option>
                    @foreach ($colleges as $id => $code)<option value="{{ $id }}" @selected(($filters['college'] ?? 0) === $id)>{{ $code }}</option>@endforeach
                </select>
            @endif
            <button class="rounded-xl border border-slate-200 bg-white px-4 py-2 font-semibold text-slate-700">Search</button>
            @if ($filters)<a href="{{ route('plans.index', ['tab' => $tab]) }}" class="font-semibold text-blue-600">Clear</a>@endif
        </form>

        {{-- Every plan starts folded to one line --}}
        <div class="mt-4 space-y-3">
            @forelse ($plans as $plan)
                @php $s = $plan->student; @endphp
                <details class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2 px-5 py-3">
                        <span>
                            <span class="block text-sm font-semibold text-slate-900">{{ $s->full_name }}</span>
                            @if ($s->program?->college || $s->program)
                                <span class="mt-0.5 block text-xs text-slate-400">{{ collect([$s->program?->college?->name, $s->program?->name])->filter()->implode(' · ') }}</span>
                            @endif
                        </span>
                        <span class="flex items-center gap-3 text-xs text-slate-500">
                            {{ $plan->items->count() }} {{ str('action')->plural($plan->items->count()) }} · review {{ $plan->review_on->format('M j') }}
                            <span class="rounded-full px-3 py-1 font-semibold {{ $s->risk_level->badge() }}">{{ $s->risk_level->label() }}</span>
                        </span>
                    </summary>
                    <article class="border-t border-slate-100 p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <a href="{{ route($showRoute, $s) }}" class="text-base font-semibold text-slate-900 hover:text-blue-700">{{ $s->full_name }}</a>
                            <p class="mt-0.5 text-xs text-slate-400">
                                {{ $s->company?->name ?? 'No company' }} &middot; started {{ $plan->started_on->format('M j') }} &middot; review {{ $plan->review_on->format('M j') }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2 text-[11px] font-semibold">
                            <span class="rounded-full px-3 py-1 {{ $levelCls[$plan->level_at_start] ?? 'bg-slate-100 text-slate-600' }}">Started: {{ $levelTxt[$plan->level_at_start] ?? $plan->level_at_start }}</span>
                            <span class="rounded-full px-3 py-1 {{ $s->risk_level->badge() }}">Now: {{ $s->risk_level->label() }}</span>
                            @if ($plan->outcome)
                                @php [$ol, $oc] = $outcomes[$plan->outcome] ?? ['Closed', 'bg-slate-100 text-slate-600']; @endphp
                                <span class="rounded-full px-3 py-1 {{ $oc }}">{{ $ol }}</span>
                            @endif
                        </div>
                    </div>

                    @if (! empty($plan->reasons))
                        <p class="mt-3 flex flex-wrap items-center gap-1.5 text-[11px] text-slate-400">
                            Responding to
                            @foreach ($plan->reasons as $r)
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-medium text-slate-600">{{ $r['label'] }}</span>
                            @endforeach
                        </p>
                    @endif

                    <ul class="mt-4 divide-y divide-slate-100 rounded-xl border border-slate-100">
                        @foreach ($plan->items as $item)
                            @php $p = $progress[$item->id] ?? null; @endphp
                            <li class="px-4 py-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-medium text-slate-800">
                                        {{ $item->action_key === 'custom' ? $item->note : $item->label }}
                                        @if ($item->required_by_coordinator)<span class="ml-1 rounded-full bg-violet-50 px-2 py-0.5 text-[10px] font-semibold text-violet-700">Required</span>@endif
                                    </p>
                                    <span class="text-[11px] text-slate-400">due {{ $item->due_on->format('M j') }}
                                        @if ($tab === 'closed' && in_array($item->status, ['done', 'missed'], true))
                                            &middot; <span class="font-semibold {{ $item->status === 'done' ? 'text-emerald-600' : 'text-rose-600' }}">{{ $item->status === 'done' ? 'met' : 'missed' }}</span>
                                        @endif
                                    </span>
                                </div>
                                @if ($p)
                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full {{ $p['met'] ? 'bg-emerald-500' : 'bg-blue-600' }}" style="width: {{ $p['percent'] }}%"></div></div>
                                    <p class="mt-1.5 text-xs text-slate-500">{{ $p['text'] }}</p>
                                @endif

                                @if (! $readOnly && $item->metric === 'self_report' && $plan->status === 'active' && ! $item->confirmed_at)
                                    <form method="POST" action="{{ route('plans.items.confirm', $item) }}" class="mt-2">
                                        @csrf @method('PATCH')
                                        <button class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Confirm it was done</button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    @if ($plan->coordinator_note)
                        <p class="mt-3 text-xs text-slate-500"><span class="font-semibold">Note:</span> {{ $plan->coordinator_note }}</p>
                    @endif

                    @if (! $readOnly && $plan->status === 'pending')
                        <form method="POST" action="{{ route('plans.decide', $plan) }}" class="mt-4 flex flex-wrap items-center gap-3">
                            @csrf @method('PATCH')
                            <input type="text" name="note" maxlength="300" placeholder="Note to the student (optional)"
                                   class="min-w-[14rem] flex-1 rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <button name="decision" value="declined" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Decline</button>
                            <button name="decision" value="approved" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Approve</button>
                        </form>
                    @endif

                    @if (! $readOnly && $plan->is_open)
                        <details class="mt-4 text-sm">
                            <summary class="cursor-pointer text-xs font-semibold text-slate-500 hover:text-slate-700">More actions</summary>
                            <div class="mt-3 grid gap-4 md:grid-cols-2">
                                @if ($plan->items->count() < 3)
                                    <form method="POST" action="{{ route('plans.require', $plan) }}" class="flex gap-2">
                                        @csrf
                                        <select name="action" class="min-w-0 flex-1 rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-blue-500 focus:outline-none">
                                            @foreach ($catalog as $key => $def)
                                                @unless ($plan->items->contains('action_key', $key))
                                                    <option value="{{ $key }}">{{ $def['label'] }}</option>
                                                @endunless
                                            @endforeach
                                        </select>
                                        <button class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Require this</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('plans.close', $plan) }}" class="flex gap-2" onsubmit="return confirm('Close this plan?')">
                                    @csrf @method('PATCH')
                                    <input type="text" name="note" maxlength="300" placeholder="Why (optional)" class="min-w-0 flex-1 rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-blue-500 focus:outline-none">
                                    <button class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Close plan</button>
                                </form>
                            </div>
                        </details>
                    @endif
                </article>
                </details>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center text-sm text-slate-400">
                    {{ $filters ? 'No plans match these filters.' : ['pending' => 'No plans are waiting for approval.', 'active' => 'No plans are in progress.', 'closed' => 'No finished plans yet.'][$tab] }}
                </div>
            @endforelse
        </div>

        @if ($plans->hasPages())
            <div class="mt-6">{{ $plans->links() }}</div>
        @endif
    </div>
</x-layouts.app>

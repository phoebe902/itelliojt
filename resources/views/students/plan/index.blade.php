@php
    $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 1), '0'), '.');
    $outcomes = [
        'helped'     => ['It helped',            'bg-emerald-50 text-emerald-700'],
        'not_helped' => ['Little change',        'bg-amber-50 text-amber-700'],
        'abandoned'  => ['Closed early',         'bg-slate-100 text-slate-600'],
        'declined'   => ['Not approved',         'bg-slate-100 text-slate-600'],
    ];
    $late = $analysis && $analysis['projected_finish'] && $analysis['projected_finish']->gt($analysis['deadline']);
@endphp

<x-layouts.app title="My action plan">
    <div x-data="{ picked: @js(old('actions', [])), custom: @js(old('custom', '')), max: {{ $max }}, preview: @js($preview ?? null),
                   get total() { return this.picked.length + (this.custom.trim() ? 1 : 0); },
                   get chosen() { return this.preview ? this.picked.map(k => this.preview.actions[k]).filter(Boolean) : []; },
                   // the quickest finish any chosen action gives
                   get best() { return this.chosen.filter(a => a.finish).sort((a, b) => a.finish.localeCompare(b.finish))[0] || null; },
                   get extended() { return this.chosen.some(a => a.extension); },
                   get fixed() {
                       const gone = new Set(this.chosen.flatMap(a => a.clears));
                       if (this.extended || (this.best && this.best.finish <= this.preview.deadline)) gone.add('pace');
                       return gone;
                   },
                   // the open tasks: as they are, or rearranged at the pace the chosen actions give
                   get tasks() {
                       const t = this.preview && this.preview.tasks;
                       if (! t) return [];
                       if (this.best) return t.byWeekly[String(Math.trunc(this.best.weekly))] || t.now;
                       if (this.picked.some(k => t.reorder.includes(k))) return t.byWeekly[t.base] || t.now;
                       return t.now;
                   },
                   get rearranged() { return this.picked.length > 0 && this.tasks.some(r => r.moved); },
                   stateLabel(s) { return { revision: 'Revision', overdue: 'Overdue', in_progress: 'In progress', upcoming: 'Upcoming' }[s] || s; },
                   get left() { return this.preview ? this.preview.reasons.filter(r => ! this.fixed.has(r.key)) : []; } }">

        {{-- Header --}}
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Stay on track</p>
            <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">My action plan</h1>
        </div>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
        @endif

        {{-- Where you stand --}}
        @if (! $analysis)
            <section class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                <p class="text-sm font-semibold text-slate-700">Your plan starts once you are placed with a company</p>
                <p class="mt-1 text-xs text-slate-400">We need your host company and end date to work out what you should aim for each week.</p>
            </section>
        @else
            <div class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs text-slate-500">Your recent pace</p>
                    <p class="mt-2 text-2xl font-medium text-slate-900">{{ $n($analysis['pace_per_week']) }}<span class="text-sm font-normal text-slate-400"> h / week</span></p>
                    
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs text-slate-500">Needed to finish on time</p>
                    @if ($analysis['remaining'] <= 0)
                        <p class="mt-2 text-2xl font-medium text-emerald-600">Done</p>
                        
                    @elseif ($analysis['needs_extension'])
                        <p class="mt-2 text-2xl font-medium text-rose-600">50+<span class="text-sm font-normal text-slate-400"> h / week</span></p>
                        <p class="mt-1 text-[11px] text-slate-400">More than a normal week allows</p>
                    @else
                        <p class="mt-2 text-2xl font-medium text-slate-900">{{ $n($analysis['needed_per_week']) }}<span class="text-sm font-normal text-slate-400"> h / week</span></p>
                        <p class="mt-1 text-[11px] text-slate-400">Until {{ $analysis['deadline']->format('M j, Y') }}</p>
                    @endif
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs text-slate-500">At this pace you finish</p>
                    @if ($analysis['projected_finish'])
                        <p class="mt-2 text-2xl font-medium {{ $late ? 'text-rose-600' : 'text-emerald-600' }}">{{ $analysis['projected_finish']->format('M j') }}</p>
                        <p class="mt-1 text-[11px] text-slate-400">{{ $late ? 'After your ' . $analysis['deadline']->format('M j') . ' end date' : 'Before your ' . $analysis['deadline']->format('M j') . ' end date' }}</p>
                    @else
                        <p class="mt-2 text-2xl font-medium text-slate-400">No date yet</p>
                        
                    @endif
                </div>
            </div>

            <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg text-slate-900">What is slowing you down</h2>
                    @if ($trend)
                        <span class="rounded-full px-3 py-1 text-[11px] font-semibold {{ ['better' => 'bg-emerald-50 text-emerald-700', 'same' => 'bg-slate-100 text-slate-600', 'worse' => 'bg-amber-50 text-amber-700'][$trend['direction']] }}">
                            {{ ['better' => 'Better than last week', 'same' => 'About the same as last week', 'worse' => 'A bit harder than last week'][$trend['direction']] }}
                        </span>
                    @endif
                </div>

                <ul class="mt-4 divide-y divide-slate-100">
                    @forelse ($analysis['reasons'] as $r)
                        <li class="flex items-center gap-3 py-2.5">
                            <span class="h-2 w-2 shrink-0 rounded-full bg-amber-400"></span>
                            <p class="text-sm font-medium text-slate-800" title="{{ $r['detail'] }}">{{ $r['label'] }}</p>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-slate-400">Nothing is slowing you down.</li>
                    @endforelse
                </ul>
            </section>
        @endif

        {{-- The plan under way --}}
        @if ($plan)
            <section class="mt-6 overflow-hidden rounded-2xl border border-blue-200 bg-white shadow-sm">
                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-blue-50/40 p-6">
                    <div>
                        <h2 class="text-lg text-slate-900">Your plan</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            @if ($plan->status === 'pending')
                                Waiting for your coordinator to agree before it starts.
                            @else
                                Started {{ $plan->started_on->format('M j') }} &middot; reviewed on {{ $plan->review_on->format('M j') }}
                            @endif
                        </p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-[11px] font-semibold {{ $plan->status === 'pending' ? 'bg-amber-50 text-amber-700' : 'bg-blue-100 text-blue-700' }}">
                        {{ $plan->status === 'pending' ? 'Waiting for approval' : 'In progress' }}
                    </span>
                </header>

                <ul class="divide-y divide-slate-100">
                    @foreach ($plan->items as $item)
                        @php $p = $progress[$item->id] ?? null; @endphp
                        <li class="px-6 py-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-900">
                                        {{ $item->action_key === 'custom' ? $item->note : $item->label }}
                                        @if ($item->required_by_coordinator)
                                            <span class="ml-2 rounded-full bg-violet-50 px-2 py-0.5 text-[10px] font-semibold text-violet-700">Added by your coordinator</span>
                                        @endif
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400">Due {{ $item->due_on->format('M j') }}</p>
                                </div>
                                @if ($p)
                                    <span class="text-xs font-semibold {{ $p['met'] ? 'text-emerald-600' : 'text-slate-500' }}">{{ $p['met'] ? 'Met' : $p['percent'] . '%' }}</span>
                                @endif
                            </div>

                            @if ($p)
                                <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full {{ $p['met'] ? 'bg-emerald-500' : 'bg-blue-600' }}" style="width: {{ $p['percent'] }}%"></div>
                                </div>
                                <p class="mt-2 text-xs text-slate-500">{{ $p['text'] }}</p>
                            @endif

                            @if ($item->metric === 'self_report' && $plan->status === 'active' && ! $item->marked_done_at)
                                <form method="POST" action="{{ route('student.plan.items.done', $item) }}" class="mt-3">
                                    @csrf
                                    <button class="rounded-lg border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">I did this</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>

                @if ($plan->coordinator_note)
                    <p class="border-t border-slate-100 bg-slate-50/60 px-6 py-4 text-xs text-slate-600"><span class="font-semibold">Note from your coordinator:</span> {{ $plan->coordinator_note }}</p>
                @endif

                <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-6 py-4">
                    <a href="{{ route('student.progress.index') }}#catch-up" class="text-xs font-semibold text-blue-600 hover:text-blue-800">See a catch-up schedule for your weekly tasks</a>
                    <form method="POST" action="{{ route('student.plan.abandon', $plan) }}" onsubmit="return confirm('Close this plan? Your progress so far is kept in your history.')">
                        @csrf
                        <button class="text-xs font-semibold text-slate-400 hover:text-rose-600">Close this plan</button>
                    </form>
                </footer>
            </section>

        {{-- On track: nothing to plan --}}
        @elseif ($analysis && ! $atRisk)
            <section class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-6 text-center">
                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-emerald-500 text-white">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 12.75l6 6 9-13.5" /></svg>
                </span>
                <p class="mt-3 text-base font-semibold text-emerald-900">You are on track</p>
                <p class="mt-1 text-sm text-emerald-800">No action plan needed.</p>
            </section>

        {{-- Choose what to do (at risk only) --}}
        @elseif ($analysis && count($suggestions))
            <form method="POST" action="{{ route('student.plan.store') }}" class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                @csrf
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-lg text-slate-900">Choose how you will get back on track</h2>
                        <p class="mt-1 text-xs text-slate-400">Pick up to {{ $max }}.</p>
                    </div>
                    <p class="text-xs font-semibold text-slate-500"><span x-text="total"></span> of {{ $max }} chosen</p>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach ($suggestions as $s)
                        <label class="relative flex flex-col rounded-2xl border p-5 transition"
                               :class="[picked.includes('{{ $s['key'] }}') ? 'border-blue-600 bg-blue-50/40' : 'border-slate-200 hover:border-blue-300',
                                        (total >= max && ! picked.includes('{{ $s['key'] }}')) ? 'cursor-not-allowed opacity-50' : 'cursor-pointer']">
                            <input type="checkbox" name="actions[]" value="{{ $s['key'] }}" x-model="picked" class="sr-only"
                                   :disabled="total >= max && ! picked.includes('{{ $s['key'] }}')">
                            <span class="flex items-start justify-between gap-3">
                                <span class="text-sm font-semibold text-slate-900">{{ $s['label'] }}</span>
                                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border text-white"
                                      :class="picked.includes('{{ $s['key'] }}') ? 'border-blue-600 bg-blue-600' : 'border-slate-300'">
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 12.75l6 6 9-13.5" /></svg>
                                </span>
                            </span>
                            <span class="mt-2 text-xs text-slate-500">{{ $s['summary'] }}</span>
                            @if ($s['approval'])
                                <span class="mt-3 w-fit rounded-full bg-amber-50 px-2.5 py-0.5 text-[10px] font-semibold text-amber-700">Coordinator must agree</span>
                            @endif
                        </label>
                    @endforeach
                </div>

                {{-- Result preview: updates as actions are picked --}}
                <div class="mt-5 rounded-2xl border p-5 transition"
                     :class="! total ? 'border-dashed border-slate-300 bg-slate-50' : (left.length ? 'border-amber-200 bg-amber-50' : 'border-emerald-200 bg-emerald-50')">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">If you do this</p>

                    <p x-show="! picked.length" class="mt-2 text-sm text-slate-400">Pick an action to see the result.</p>

                    <div x-show="picked.length" x-cloak class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs text-slate-500">You finish</p>
                            <p class="mt-1 flex flex-wrap items-baseline gap-x-2 text-lg font-semibold text-slate-900">
                                <template x-if="preview && preview.nowLabel">
                                    <span :class="best || extended ? 'text-sm font-normal text-slate-400 line-through' : ''" x-text="preview.nowLabel"></span>
                                </template>
                                <template x-if="best">
                                    <span class="flex items-baseline gap-2">
                                        <span class="text-slate-400">&rarr;</span>
                                        <span :class="best.finish <= preview.deadline ? 'text-emerald-600' : 'text-amber-600'" x-text="best.finishLabel"></span>
                                    </span>
                                </template>
                                <template x-if="! best && extended">
                                    <span class="text-emerald-600">with a later end date</span>
                                </template>
                            </p>
                            <p class="mt-0.5 text-[11px] text-slate-500">End date <span x-text="preview ? preview.deadlineLabel : ''"></span></p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Still slowing you down</p>
                            <p x-show="! left.length" class="mt-1 text-lg font-semibold text-emerald-600">Nothing</p>
                            <ul x-show="left.length" class="mt-1 space-y-0.5">
                                <template x-for="r in left" :key="r.key"><li class="text-sm font-medium text-slate-800" x-text="r.label"></li></template>
                            </ul>
                        </div>
                    </div>

                    {{-- The open weekly tasks, rearranged as you choose --}}
                    <div x-show="tasks.length" x-cloak class="mt-5 border-t border-slate-200/70 pt-4">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-xs font-semibold text-slate-600">Your tasks</p>
                            <p class="text-[11px] font-semibold" :class="rearranged ? 'text-blue-600' : 'text-slate-400'" x-text="rearranged ? 'Rearranged' : 'As they are now'"></p>
                        </div>
                        <ol class="mt-2 divide-y divide-slate-200/70 rounded-xl border border-slate-200/70 bg-white">
                            <template x-for="r in tasks" :key="r.label">
                                <li class="flex items-center gap-3 px-3 py-2">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[11px] font-semibold text-slate-600" x-text="r.n"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-slate-800"><span x-text="r.label"></span> <span class="font-normal text-slate-400" x-text="'· ' + r.title"></span></span>
                                        <span class="text-[11px] text-slate-400"><span x-text="r.hours"></span> h · <span x-text="stateLabel(r.state)"></span></span>
                                    </span>
                                    <span class="shrink-0 text-right text-xs">
                                        <span x-show="rearranged && r.moved" class="mr-1.5 text-slate-400 line-through" x-text="r.was"></span>
                                        <span class="font-semibold" :class="r.late ? 'text-rose-600' : 'text-slate-800'" x-text="'Due ' + r.due"></span>
                                    </span>
                                </li>
                            </template>
                        </ol>
                    </div>

                    <p x-show="picked.length" x-cloak class="mt-3 text-xs font-semibold" :class="left.length ? 'text-amber-700' : 'text-emerald-700'"
                       x-text="left.length ? 'Better, but not fully fixed. Add another action.' : 'This should get you back on track.'"></p>
                </div>

                <label class="mt-5 block text-xs font-semibold text-slate-600">Or write your own action <span class="font-normal text-slate-400">(optional)</span>
                    <input type="text" name="custom" x-model="custom" maxlength="160" placeholder="For example: finish my report every Friday"
                           :disabled="picked.length >= max && ! custom.trim()"
                           class="mt-1 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 disabled:opacity-50">
                </label>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-[11px] text-slate-400">Your coordinator can see your plan.</p>
                    <button :disabled="total < 1" class="rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">Start my plan</button>
                </div>
            </form>
        @endif

        {{-- History --}}
        @if ($history->isNotEmpty())
            <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg text-slate-900">Earlier plans</h2>
                <ul class="mt-4 divide-y divide-slate-100">
                    @foreach ($history as $h)
                        @php [$label, $cls] = $outcomes[$h->outcome] ?? ['Closed', 'bg-slate-100 text-slate-600']; @endphp
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div>
                                <p class="text-sm font-medium text-slate-800">{{ $h->items->map(fn ($i) => $i->action_key === 'custom' ? $i->note : $i->label)->join(' · ') }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ $h->started_on->format('M j') }} to {{ ($h->closed_at ?? $h->review_on)->format('M j, Y') }}</p>
                            </div>
                            <span class="rounded-full px-3 py-1 text-[11px] font-semibold {{ $cls }}">{{ $label }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layouts.app>

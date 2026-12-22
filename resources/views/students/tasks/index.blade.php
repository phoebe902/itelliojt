@php
    $icons = [
        'clock'     => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'paperclip' => 'M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13',
        'calendar'  => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
        'check'     => 'M4.5 12.75l6 6 9-13.5',
        'close'     => 'M6 18L18 6M6 6l12 12',
        'arrow'     => 'M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3',
        'upload'    => 'M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5',
        'link'      => 'M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244',
        'lock'      => 'M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z',
        'chat'      => 'M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM2.25 12.76c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.076-4.076a1.526 1.526 0 011.037-.443 48.282 48.282 0 005.68-.494c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z',
    ];
@endphp

<x-layouts.app title="My tasks">

    <div x-data="myTasks" @keydown.escape.window="close()">

        {{-- Header --}}
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Intern workspace</p>
            <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">My tasks</h1>
        </div>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        {{-- Suggested order: only sorts this list. The supervisor's tasks and dates are not changed. --}}
        @php $suggestions['items'] = array_values(array_filter($suggestions['items'], fn ($r) => $r['rank'] <= 2)); @endphp
        @if (count($suggestions['items']))
            @php
                $tagTone = [
                    'rose'  => 'bg-rose-50 text-rose-700',
                    'amber' => 'bg-amber-50 text-amber-700',
                    'blue'  => 'bg-blue-50 text-blue-700',
                    'slate' => 'bg-slate-100 text-slate-500',
                ];
            @endphp
            <section class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="border-b border-slate-100 p-6">
                    <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Suggested order</p>
                    <h2 class="mt-1 text-lg text-slate-900">What to do first</h2>
                    @if (! empty($suggestions['headline']))
                        <p class="mt-1 text-xs text-slate-500">{{ $suggestions['headline'] }}</p>
                    @endif
                    @if ($atRisk)
                        <a href="{{ route('student.plan.index') }}" class="mt-3 inline-block text-xs font-semibold text-blue-600 hover:text-blue-800">See your action plan</a>
                    @endif
                </header>

                <ol class="divide-y divide-slate-100">
                    @foreach ($suggestions['items'] as $row)
                        @php $t = $row['task']; @endphp
                        <li class="px-6 py-4">
                            <div class="flex items-start gap-4">
                                <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600">{{ $loop->iteration }}</span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-semibold text-slate-900">Week {{ $t->week_no }} &middot; {{ $t->title }}</p>
                                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-semibold {{ $tagTone[$row['tone']] }}">{{ $row['tag'] }}</span>
                                        @if ($atRisk && $row['in_plan'])<span class="rounded-full bg-violet-50 px-2.5 py-0.5 text-[10px] font-semibold text-violet-700">In your action plan</span>@endif
                                        @if ($row['fixed'])<span class="rounded-full bg-slate-800 px-2.5 py-0.5 text-[10px] font-semibold text-white">Fixed deadline</span>@endif
                                    </div>

                                    @if ($row['pending'])
                                        <p class="mt-2 text-xs text-amber-700">You asked to move this to {{ $row['pending']->proposed_due_on->format('M j') }}. Waiting for your supervisor.</p>
                                    @elseif ($row['decision'])
                                        <p class="mt-2 text-xs {{ $row['decision']->status === 'approved' ? 'text-emerald-700' : 'text-slate-500' }}">
                                            {{ $row['decision']->status === 'approved' ? 'Your supervisor moved the due date.' : 'Your supervisor kept the due date.' }}
                                            @if ($row['decision']->response) &ldquo;{{ $row['decision']->response }}&rdquo; @endif
                                        </p>
                                    @endif

                                    @if ($row['can_move'])
                                        <details class="mt-2">
                                            <summary class="cursor-pointer text-xs font-semibold text-blue-600 hover:text-blue-800">Ask for more time</summary>
                                            <form method="POST" action="{{ route('student.tasks.reschedule', $t) }}" class="mt-3 flex flex-wrap items-end gap-3">
                                                @csrf
                                                <label class="text-[11px] font-semibold text-slate-500">New due date
                                                    <input type="date" name="proposed_due_on" required min="{{ $t->due_on->copy()->addDay()->toDateString() }}" max="{{ $t->due_on->copy()->addDays(21)->toDateString() }}"
                                                           class="mt-1 block rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                                                </label>
                                                <label class="min-w-[14rem] flex-1 text-[11px] font-semibold text-slate-500">Why
                                                    <input type="text" name="reason" required maxlength="300" placeholder="A short reason for your supervisor"
                                                           class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                                                </label>
                                                <button class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">Send request</button>
                                            </form>
                                        </details>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>

            </section>
        @endif

        {{-- Stat cards --}}
        <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3">
            <div class="flex items-center gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['check'] }}" /></svg>
                </span>
                <div>
                    <p class="text-xs text-slate-500">Hours verified</p>
                    <p class="text-2xl font-medium text-slate-900" x-text="creditedHours()"></p>
                    <p class="text-[11px] text-slate-400">of <span x-text="totalHours"></span> required hours</p>
                </div>
            </div>

            <div class="flex items-center gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['calendar'] }}" /></svg>
                </span>
                <div>
                    <p class="text-xs text-slate-500">Tasks to submit</p>
                    <p class="text-2xl font-medium text-slate-900" x-text="count('todo')"></p>
                    <p class="text-[11px] text-slate-400"><span x-text="count('revision')"></span> need a revision</p>
                </div>
            </div>

            <div class="flex items-center gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['clock'] }}" /></svg>
                </span>
                <div>
                    <p class="text-xs text-slate-500">Waiting for review</p>
                    <p class="text-2xl font-medium text-slate-900" x-text="count('submitted')"></p>
                    <p class="text-[11px] text-slate-400">With <span x-text="intern.supervisor"></span></p>
                </div>
            </div>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-[1fr_320px]">

            {{-- Weekly plan --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 p-6">
                    <div>
                        <h2 class="text-xl text-slate-900">Weekly tasks</h2>
                    </div>

                    <div class="inline-flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1">
                        @foreach ($filters as $key => $label)
                            <button type="button" @click="filter = '{{ $key }}'"
                                    :class="filter === '{{ $key }}' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                                    class="rounded-lg px-3 py-1.5 text-[11px] font-semibold transition">{{ $label }}</button>
                        @endforeach
                    </div>
                </header>

                <ul class="divide-y divide-slate-100">
                    <template x-for="(w, i) in visible()" :key="w.id">
                        <li class="px-6 py-5" :class="isCurrent(w) ? 'bg-blue-50/30' : ''">
                            <div class="flex flex-wrap items-start gap-5 sm:flex-nowrap">

                                <div class="flex h-[76px] w-16 shrink-0 flex-col items-center justify-center rounded-xl border bg-white"
                                     :class="isCurrent(w) ? 'border-blue-300' : 'border-slate-200'">
                                    <span class="text-[9px] font-semibold uppercase tracking-wide text-slate-400">Week</span>
                                    <span class="text-2xl font-medium leading-tight text-slate-800" x-text="String(weekNo(w)).padStart(2, '0')"></span>
                                    <span class="text-[10px] text-slate-400"><span x-text="hoursPerWeek"></span> hrs</span>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-semibold text-slate-900" x-text="w.title"></p>
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold" :class="statusStyles[w.status].class" x-text="statusStyles[w.status].label"></span>
                                        <span x-show="isCurrent(w)" class="rounded-full bg-blue-600 px-2 py-0.5 text-[10px] font-semibold text-white">This week</span>
                                    </div>
                                    <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-500" x-text="w.body"></p>

                                    <div class="mt-2.5 flex flex-wrap items-center gap-x-5 gap-y-1 text-[11px] text-slate-400">
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['calendar'] }}" /></svg>
                                            <span x-text="w.range"></span>
                                        </span>
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['paperclip'] }}" /></svg>
                                            Proof: <span x-text="proofLabel(w.proofType)"></span>
                                        </span>
                                        <span x-show="w.proof" class="inline-flex items-center gap-1.5 font-medium text-blue-600">
                                            <span x-text="w.proof"></span>
                                        </span>
                                    </div>
                                </div>

                                <div class="flex shrink-0 items-center justify-end sm:w-44">
                                    <template x-if="w.status === 'in_progress'">
                                        <button type="button" @click="openSubmit(w)"
                                                class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-md shadow-blue-600/20 transition hover:bg-blue-700">
                                            <span x-text="w.proofType === 'none' ? 'Mark as done' : 'Submit proof'"></span>
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['arrow'] }}" /></svg>
                                        </button>
                                    </template>
                                    <template x-if="w.status === 'revision'">
                                        <button type="button" @click="openSubmit(w)"
                                                class="inline-flex items-center gap-2 rounded-lg bg-rose-600 px-4 py-2 text-xs font-semibold text-white shadow-md shadow-rose-600/20 transition hover:bg-rose-700">
                                            Resubmit proof
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['arrow'] }}" /></svg>
                                        </button>
                                    </template>
                                    <template x-if="w.status === 'submitted'">
                                        <span class="inline-flex items-center gap-2 text-[11px] font-medium text-amber-600">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['clock'] }}" /></svg>
                                            Awaiting review
                                        </span>
                                    </template>
                                    <template x-if="w.status === 'approved'">
                                        <span class="inline-flex items-center gap-2 text-[11px] font-semibold text-emerald-600">
                                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-500 text-white">
                                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['check'] }}" /></svg>
                                            </span>
                                            Hours verified
                                        </span>
                                    </template>
                                    <template x-if="w.status === 'upcoming'">
                                        <span class="inline-flex items-center gap-2 text-[11px] font-medium text-slate-400">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['lock'] }}" /></svg>
                                            Opens <span x-text="w.range.split(' – ')[0]"></span>
                                        </span>
                                    </template>
                                </div>
                            </div>

                            {{-- Supervisor feedback --}}
                            <div x-show="w.feedback" class="mt-4 flex gap-3 rounded-xl border p-4 sm:ml-[84px]"
                                 :class="w.status === 'revision' ? 'border-rose-100 bg-rose-50/60' : 'border-slate-200 bg-slate-50'">
                                <svg class="mt-0.5 h-4 w-4 shrink-0" :class="w.status === 'revision' ? 'text-rose-500' : 'text-slate-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['chat'] }}" /></svg>
                                <div>
                                    <p class="text-[11px] font-semibold text-slate-700">Feedback from <span x-text="intern.supervisor"></span></p>
                                    <p class="mt-0.5 text-xs leading-relaxed text-slate-600" x-text="w.feedback"></p>
                                </div>
                            </div>
                        </li>
                    </template>
                </ul>

                <p x-show="visible().length === 0" x-cloak class="px-6 py-16 text-center text-sm text-slate-400">
                    Nothing here yet. Tasks that match this filter will show up here.
                </p>
            </section>

            {{-- Side panels --}}
            <aside class="space-y-6 self-start">

                <section class="rounded-2xl border border-blue-100 bg-blue-50/40 p-6 shadow-sm">
                    <h2 class="text-lg text-slate-900">OJT hour progress</h2>
                    <p class="mt-3 text-2xl font-medium text-slate-900">
                        <span x-text="creditedHours()"></span>
                        <span class="text-sm font-normal text-slate-400">/ <span x-text="totalHours"></span> hours</span>
                    </p>

                    <div class="mt-4 flex h-2 overflow-hidden rounded-full bg-slate-200/70">
                        <span class="h-full bg-blue-600 transition-all" :style="`width: ${pct(creditedHours())}%`"></span>
                        <span class="h-full bg-blue-300 transition-all" :style="`width: ${pct(pendingHours())}%`"></span>
                    </div>

                    <ul class="mt-4 space-y-2 text-[11px] text-slate-500">
                        <li class="flex items-center justify-between"><span class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>Verified</span><span class="font-semibold text-slate-800"><span x-text="creditedHours()"></span> hrs</span></li>
                        <li class="flex items-center justify-between"><span class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-blue-300"></span>Waiting for verification</span><span class="font-semibold text-slate-800"><span x-text="pendingHours()"></span> hrs</span></li>
                        <li class="flex items-center justify-between"><span class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-slate-300"></span>Remaining</span><span class="font-semibold text-slate-800"><span x-text="totalHours - creditedHours()"></span> hrs</span></li>
                    </ul>
                    <p class="mt-4 text-[11px] text-slate-400"><span x-text="pct(creditedHours())"></span>% of your OJT completed</p>
                </section>
            </aside>
        </div>

        {{-- ============ Submit proof modal ============ --}}
        <div x-show="modal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div x-show="modal" x-transition.opacity @click="close()" class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm"></div>

            <form x-show="modal" x-transition.scale.95 @submit.prevent="submit()"
                  class="relative max-h-[92vh] w-full max-w-[525px] overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                <template x-if="target">
                    <div>
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-blue-600">Proof of completion</p>
                                <h2 class="mt-2 text-xl text-slate-900" x-text="target.status === 'revision' ? 'Resubmit your work' : 'Submit your work'"></h2>
                            </div>
                            <button type="button" @click="close()" aria-label="Close" class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-500 transition hover:bg-slate-200">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['close'] }}" /></svg>
                            </button>
                        </div>

                        <div class="mt-6 rounded-xl border border-slate-200 p-4">
                            <p class="text-[10px] text-slate-400">Week <span x-text="weekNo(target)"></span> &middot; <span x-text="target.range"></span></p>
                            <p class="mt-1 text-sm font-semibold text-slate-900" x-text="target.title"></p>
                            <p class="mt-1 text-xs text-slate-500" x-text="target.body"></p>
                        </div>

                        <div x-show="target.status === 'revision' && target.feedback" class="mt-4 rounded-xl border border-rose-100 bg-rose-50/60 p-4">
                            <p class="text-[11px] font-semibold text-rose-600">What to fix</p>
                            <p class="mt-0.5 text-xs text-slate-600" x-text="target.feedback"></p>
                        </div>

                        {{-- File --}}
                        <div x-show="target.proofType === 'file_or_link' || target.proofType === 'file_only'" class="mt-5">
                            <p class="text-[11px] font-semibold text-slate-700">Upload a file</p>
                            <label for="proof-file" class="mt-2 flex cursor-pointer flex-col items-center justify-center gap-1.5 rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-6 text-center transition hover:border-blue-400 hover:bg-blue-50/40">
                                <svg class="h-6 w-6 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['upload'] }}" /></svg>
                                <span class="text-xs font-semibold text-slate-700" x-text="file ? file.name : 'Choose a file'"></span>
                                <span class="text-[10px] text-slate-400" x-text="file ? (file.size / 1048576).toFixed(1) + ' MB' : 'PDF, image, or video up to 50 MB'"></span>
                            </label>
                            <input id="proof-file" type="file" class="sr-only" @change="file = $event.target.files[0] || null">
                        </div>

                        <p x-show="target.proofType === 'file_or_link'" class="mt-4 text-center text-[10px] font-semibold uppercase tracking-wide text-slate-300">or</p>

                        {{-- Link --}}
                        <div x-show="target.proofType === 'file_or_link' || target.proofType === 'link_only'" class="mt-4">
                            <label for="proof-link" class="text-[11px] font-semibold text-slate-700">Share a link</label>
                            <div class="relative mt-2">
                                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['link'] }}" /></svg>
                                <input id="proof-link" type="url" x-model="link" placeholder="https://drive.google.com/…"
                                       class="w-full rounded-lg border border-slate-200 py-2.5 pl-10 pr-3.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            </div>
                        </div>

                        <p x-show="target.proofType === 'none'" class="mt-5 rounded-xl bg-blue-50 p-4 text-xs text-slate-600">This task doesn't need proof. Confirm it's finished and your supervisor will review it.</p>

                        <div class="mt-5">
                            <p class="text-[11px] font-semibold text-slate-700">What did you work on each day? <span class="font-normal text-slate-400">(optional, used in your weekly accomplishment report)</span></p>
                            <template x-for="(d, i) in ['Monday','Tuesday','Wednesday','Thursday','Friday']" :key="d">
                                <input type="text" x-model="entries[i]" :placeholder="d + ' activity'" maxlength="1000"
                                    class="mt-2 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs text-slate-700 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                            </template>
                        </div>

                        <div class="mt-5">
                            <label for="proof-note" class="text-[11px] font-semibold text-slate-700">Note to your supervisor</label>
                            <textarea id="proof-note" x-model="note" rows="3" placeholder="Anything they should know about this work (optional)"
                                      class="mt-2 w-full resize-y rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"></textarea>
                        </div>

                        <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                            <button type="button" @click="close()" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancel</button>
                            <p x-show="error" x-text="error" class="mt-4 text-xs text-rose-600"></p>
                            <button type="submit" :disabled="!canSubmit() || busy"
                                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                                Send for review
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['arrow'] }}" /></svg>
                            </button>
                        </div>
                    </div>
                </template>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('myTasks', () => ({
                intern: @json($intern),
                weeks: @json($weeks),
                statusStyles: @json($statusStyles),
                totalHours: {{ $totalHours }},
                hoursPerWeek: {{ $hoursPerWeek }},

                filter: 'all',
                modal: false,
                target: null,
                file: null,
                link: '',
                note: '',

                // ---- derived ----
                creditedHours() {
                    return {{ (int) $creditedHours }};
                },
                pendingHours() {
                    return {{ (int) $pendingHours }};
                },
                count(kind) {
                    if (kind === 'todo') return this.weeks.filter(w => ['in_progress', 'revision'].includes(w.status)).length;
                    return this.weeks.filter(w => w.status === kind).length;
                },
                visible() {
                    return this.weeks.filter(w => {
                        if (this.filter === 'all') return true;
                        if (this.filter === 'todo') return ['in_progress', 'revision'].includes(w.status);
                        return w.status === this.filter;
                    });
                },
                // The first week that still needs the intern's attention is "this week".
                isCurrent(w) {
                    const cur = this.weeks.find(x => ['in_progress', 'revision'].includes(x.status));
                    return cur ? cur.id === w.id : false;
                },
                weekNo(w) {
                    return this.weeks.findIndex(x => x.id === w.id) + 1;
                },
                pct(hours) {
                    return Math.min(100, Math.round((hours / this.totalHours) * 100));
                },
                initials(name) {
                    return name.split(' ').filter(Boolean).slice(0, 2).map(p => p[0].toUpperCase()).join('');
                },
                proofLabel(type) {
                    return { file_or_link: 'file or link', file_only: 'file upload', link_only: 'link', none: 'none required' }[type];
                },

                // ---- actions ----
                openSubmit(w) {
                    this.target = w;
                    this.file = null;
                    this.link = '';
                    this.note = '';
                    this.entries = ['', '', '', '', ''];
                    this.error = '';
                    this.modal = true;
                },
                close() {
                    this.modal = false;
                    this.target = null;
                },
                canSubmit() {
                    if (!this.target) return false;
                    switch (this.target.proofType) {
                        case 'none': return true;
                        case 'file_only': return !!this.file;
                        case 'link_only': return this.link.trim() !== '';
                        default: return !!this.file || this.link.trim() !== '';
                    }
                },
                busy: false,
                error: '',
                entries: ['', '', '', '', ''],
                async submit() {
                    if (!this.canSubmit() || this.busy) return;
                    this.busy = true; this.error = '';
                    const w = this.target;
                    const fd = new FormData();
                    if (this.file) fd.append('file', this.file);
                    if (this.link.trim()) fd.append('link', this.link.trim());
                    if (this.note.trim()) fd.append('note', this.note.trim());
                    this.entries.forEach((t, i) => fd.append('entries[' + i + ']', t));
                    try {
                        const res = await fetch(@json(url('student/tasks')) + '/' + w.id + '/submit', {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '' },
                            body: fd,
                        });
                        const json = await res.json().catch(() => ({}));
                        if (!res.ok) throw new Error(json.message || Object.values(json.errors || {})[0]?.[0] || 'Could not submit.');
                        w.proof = json.proof || w.proof;
                        w.submitted = json.submitted;
                        w.feedback = null;
                        w.status = 'submitted';
                        this.close();
                    } catch (e) {
                        this.error = e.message;
                    } finally {
                        this.busy = false;
                    }
                },
            }));
        });
    </script>
</x-layouts.app>
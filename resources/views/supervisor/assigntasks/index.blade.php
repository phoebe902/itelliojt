@php
    $icons = [
        'plus'      => 'M12 4.5v15m7.5-7.5h-15',
        'layers'    => 'M6.429 9.75L2.25 12l4.179 2.25m0-4.5l5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0l4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0l-5.571 3-5.571-3',
        'clock'     => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'paperclip' => 'M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13',
        'calendar'  => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
        'check'     => 'M4.5 12.75l6 6 9-13.5',
        'close'     => 'M6 18L18 6M6 6l12 12',
        'arrow'     => 'M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3',
        'dots'      => 'M6.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM12.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM18.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0z',
        'trash'     => 'M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0',
    ];


    // status: planned | in_progress | submitted | approved

    $statusStyles = [
        'planned'     => ['label' => 'Planned',     'class' => 'bg-slate-100 text-slate-500'],
        'in_progress' => ['label' => 'In progress', 'class' => 'bg-blue-50 text-blue-600'],
        'submitted'   => ['label' => 'Submitted',   'class' => 'bg-amber-50 text-amber-600'],
        'revision'    => ['label' => 'Revision',    'class' => 'bg-rose-50 text-rose-600'],
        'approved'    => ['label' => 'Approved',    'class' => 'bg-emerald-50 text-emerald-600'],
    ];

    $filters = [
        'all' => 'All', 'planned' => 'Planned', 'in_progress' => 'In progress', 'submitted' => 'Submitted', 'approved' => 'Approved',
    ];
@endphp

<x-layouts.app title="Assign tasks">

    <div x-data="assignTasks" @keydown.escape.window="closeAll()">

        {{-- Header --}}
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Intern workspace</p>
                <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Assign tasks</h1>
            </div>

            <div class="flex items-center gap-3">
                
                <button type="button" @click="openAssignModal()" :disabled="!active"
                        class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['plus'] }}" /></svg>
                    Assign weekly plan
                </button>
            </div>
        </div>

        {{-- Stat cards --}}
        <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3">
            <div class="flex items-center gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['layers'] }}" /></svg>
                </span>
                <div>
                    <p class="text-xs text-slate-500">Active task tracks</p>
                    <p class="text-2xl font-medium text-slate-900" x-text="tracks.length"></p>
                    <p class="text-[11px] text-slate-400">Across <span x-text="tracks.length"></span> assigned interns</p>
                </div>
            </div>

            <div class="flex items-center gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-violet-50 text-violet-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['clock'] }}" /></svg>
                </span>
                <div>
                    <p class="text-xs text-slate-500">Hours assigned</p>
                    <p class="text-2xl font-medium text-slate-900" x-text="allAssignedHours()"></p>
                    <p class="text-[11px] text-slate-400"><span x-text="hoursPerWeek"></span> hours per planned week</p>
                </div>
            </div>

            <div class="flex items-center gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['paperclip'] }}" /></svg>
                </span>
                <div>
                    <p class="text-xs text-slate-500">Proofs to review</p>
                    <p class="text-2xl font-medium text-slate-900" x-text="proofsToReview()"></p>
                    <p class="text-[11px] text-slate-400">Ready for supervisor approval</p>
                </div>
            </div>
        </div>

        {{-- Workspace --}}
        <div class="mt-8 grid grid-cols-1 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:grid-cols-[260px_1fr]">

            {{-- Track list --}}
            <aside class="border-b border-slate-200 bg-slate-50/50 p-5 lg:border-b-0 lg:border-r">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-base font-medium text-slate-900">Task tracks</h2>
                        <p class="mt-0.5 text-[11px] text-slate-400">Plans by intern</p>
                    </div>
                    
                </div>

                <ul class="mt-5 space-y-2">
                    <template x-for="t in tracks" :key="t.id">
                        <li>
                            <button type="button" @click="select(t.id)"
                                    :class="activeId === t.id ? 'border-blue-200 bg-blue-50/70' : 'border-transparent hover:bg-white'"
                                    class="flex w-full items-center gap-3 rounded-xl border p-3 text-left transition">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold" :class="t.tone" x-text="initials(t.intern)"></span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center justify-between gap-2">
                                        <span class="truncate text-xs font-semibold text-slate-900" x-text="t.name"></span>
                                        <span class="shrink-0 text-[10px] text-slate-400" x-text="t.weeks.length + ' wk'"></span>
                                    </span>
                                    <span class="block truncate text-[11px] text-slate-400" x-text="t.intern"></span>
                                    <span class="mt-2 block h-1 overflow-hidden rounded-full bg-slate-200">
                                        <span class="block h-full rounded-full" :class="t.bar" :style="`width: ${pct(assignedHours(t), totalHours)}%`"></span>
                                    </span>
                                </span>
                            </button>
                        </li>
                    </template>
                </ul>

                <div class="mt-6 flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-3">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['clock'] }}" /></svg>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-700">Weekly schedule</p>
                        <p class="text-[10px] text-slate-400">8 hours/day &middot; 5 days/week</p>
                    </div>
                </div>
            </aside>

            {{-- Track detail --}}
            <section class="min-w-0">
                <template x-if="active">
                    <div>
                        <header class="flex flex-wrap items-center justify-between gap-4 p-6">
                            <div class="flex items-center gap-4">
                                <span class="flex h-12 w-12 items-center justify-center rounded-full text-xs font-semibold" :class="active.tone" x-text="initials(active.intern)"></span>
                                <div>
                                    <p class="text-[10px] font-semibold uppercase tracking-wide text-blue-600" x-text="active.department"></p>
                                    <h2 class="text-xl text-slate-900" x-text="active.name"></h2>
                                    <p class="text-[11px] text-slate-400"><span x-text="active.intern"></span> &middot; Started <span x-text="active.started"></span></p>
                                </div>
                            </div>
                            <button type="button" @click="openAssignModal()" :disabled="remainingHours() <= 0"
                                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['plus'] }}" /></svg>
                                Add weeks
                            </button>
                        </header>

                        {{-- Progress --}}
                        <div class="px-6 pb-2">
                            <div class="rounded-2xl border border-blue-100 bg-blue-50/40 p-5">
                                <div class="flex flex-wrap items-end justify-between gap-3">
                                    <div>
                                        <p class="text-[11px] text-slate-500">OJT hour progress</p>
                                        <p class="mt-1 text-2xl font-medium text-slate-900">
                                            <span x-text="approvedHours(active)"></span>
                                            <span class="text-sm font-normal text-slate-400">/ <span x-text="totalHours"></span> hours</span>
                                        </p>
                                    </div>
                                    <div class="text-right text-[11px] text-slate-500">
                                        <p><span x-text="assignedHours(active)"></span> hours assigned</p>
                                        <p class="mt-1 font-semibold text-blue-600"><span x-text="pct(approvedHours(active), totalHours)"></span>% completed</p>
                                    </div>
                                </div>

                                <div class="mt-4 flex h-2 overflow-hidden rounded-full bg-slate-200/70">
                                    <span class="h-full bg-blue-600 transition-all" :style="`width: ${pct(approvedHours(active), totalHours)}%`"></span>
                                    <span class="h-full bg-blue-300 transition-all" :style="`width: ${pct(assignedHours(active) - approvedHours(active), totalHours)}%`"></span>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-[10px] text-slate-400">
                                    <div class="flex items-center gap-4">
                                        <span class="flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>Approved</span>
                                        <span class="flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-blue-300"></span><span x-text="assignedHours(active) - approvedHours(active)"></span> scheduled hours</span>
                                    </div>
                                    <span><span x-text="remainingHours()"></span> hours still unplanned</span>
                                </div>
                            </div>
                        </div>

                        {{-- Weekly plan --}}
                        <div class="px-6 pb-6 pt-6">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-base font-medium text-slate-900">Weekly task plan</h3>
                                    <p class="mt-0.5 text-[11px] text-slate-400"><span x-text="active.weeks.length"></span> weeks &middot; <span x-text="hoursPerWeek"></span> hours each</p>
                                </div>

                                <div class="inline-flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1">
                                    @foreach ($filters as $key => $label)
                                        <button type="button" @click="filter = '{{ $key }}'"
                                                :class="filter === '{{ $key }}' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                                                class="rounded-lg px-3 py-1.5 text-[11px] font-semibold transition">{{ $label }}</button>
                                    @endforeach
                                </div>
                            </div>

                            <ul class="mt-4 divide-y divide-slate-100 border-t border-slate-100">
                                <template x-for="w in visibleWeeks()" :key="w.id">
                                    <li class="flex flex-wrap items-center gap-5 py-5 sm:flex-nowrap">

                                        <div class="flex h-[76px] w-16 shrink-0 flex-col items-center justify-center rounded-xl border border-slate-200 bg-white">
                                            <span class="text-[9px] font-semibold uppercase tracking-wide text-slate-400">Week</span>
                                            <span class="text-2xl font-medium leading-tight text-slate-800" x-text="String(weekNumber(w)).padStart(2, '0')"></span>
                                            <span class="text-[10px] text-slate-400"><span x-text="hoursPerWeek"></span> hrs</span>
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="text-sm font-semibold text-slate-900" x-text="w.title"></p>
                                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold" :class="statusStyles[w.status].class" x-text="statusStyles[w.status].label"></span>
                                                <button type="button" x-show="w.status !== 'approved'" @click="toggleFixed(w)"
                                                        :title="w.fixed ? 'Interns cannot ask to move this date. Click to unlock.' : 'Lock this date so interns cannot ask to move it.'"
                                                        class="rounded-full border px-2 py-0.5 text-[10px] font-semibold transition"
                                                        :class="w.fixed ? 'border-violet-200 bg-violet-50 text-violet-700' : 'border-slate-200 text-slate-400 hover:border-slate-300 hover:text-slate-600'"
                                                        x-text="w.fixed ? 'Fixed deadline' : 'Make fixed'"></button>
                                            </div>
                                            <p class="mt-1 text-xs leading-relaxed text-slate-500" x-text="w.body || 'No instructions added.'"></p>
                                            <div class="mt-2.5 flex flex-wrap items-center gap-x-5 gap-y-1 text-[11px] text-slate-400">
                                                <span class="inline-flex items-center gap-1.5">
                                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['calendar'] }}" /></svg>Mon&ndash;Fri
                                                </span>
                                                <span class="inline-flex items-center gap-1.5">
                                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['clock'] }}" /></svg>8 hours daily
                                                </span>
                                                <span x-show="w.proof" class="inline-flex items-center gap-1.5 font-medium text-blue-600">
                                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['paperclip'] }}" /></svg>
                                                    <span x-text="w.proof"></span>
                                                </span>
                                            </div>
                                        </div>

                                        <div class="flex shrink-0 items-center justify-end sm:w-40">
                                            <template x-if="w.status === 'approved'">
                                                <span class="inline-flex items-center gap-2 text-[11px] font-semibold text-emerald-600">
                                                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-500 text-white">
                                                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['check'] }}" /></svg>
                                                    </span>
                                                    Hours credited
                                                </span>
                                            </template>

                                            <template x-if="w.status === 'submitted'">
                                                <button type="button" @click="openReview(w)"
                                                        class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-md shadow-blue-600/20 transition hover:bg-blue-700">
                                                    Review proof
                                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['arrow'] }}" /></svg>
                                                </button>
                                            </template>

                                            <template x-if="w.status === 'in_progress'">
                                                <span class="text-[11px] font-medium text-slate-400">Awaiting submission</span>
                                            </template>

                                            <template x-if="w.status === 'planned'">
                                                <button type="button" @click="removeWeek(w)" aria-label="Remove week"
                                                        class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-300 transition hover:bg-rose-50 hover:text-rose-500">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['trash'] }}" /></svg>
                                                </button>
                                            </template>
                                        </div>
                                    </li>
                                </template>
                            </ul>

                            <p x-show="visibleWeeks().length === 0" x-cloak class="py-14 text-center text-sm text-slate-400">
                                <span x-show="active.weeks.length === 0">No weeks planned yet. Use <strong class="font-semibold text-slate-600">Add weeks</strong> to build this intern's plan.</span>
                                <span x-show="active.weeks.length > 0">No weeks match this filter.</span>
                            </p>
                        </div>
                    </div>
                </template>

                <p x-show="!active" x-cloak class="px-6 py-24 text-center text-sm text-slate-400">
                    No task tracks yet. Create one to start planning an intern's weeks.
                </p>
            </section>
        </div>

        {{-- ============ Assign weekly plan modal ============ --}}
        <div x-show="modal === 'assign'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div x-show="modal === 'assign'" x-transition.opacity @click="closeAll()" class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm"></div>

            <form x-show="modal === 'assign'" x-transition.scale.95 @submit.prevent="submitAssign()"
                  class="relative max-h-[92vh] w-full max-w-[525px] overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-blue-600">Weekly assignment</p>
                        <h2 class="mt-2 text-xl text-slate-900">Assign tasks to <span x-text="picked.length > 1 ? picked.length + ' interns' : (active ? active.intern : '')"></span></h2>
                    </div>
                    <button type="button" @click="closeAll()" aria-label="Close" class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-500 transition hover:bg-slate-200">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['close'] }}" /></svg>
                    </button>
                </div>

                <div class="mt-5" x-show="tracks.length > 1">
                    <div class="flex items-center justify-between">
                        <p class="text-[11px] font-semibold text-slate-700">Assign to <span class="font-normal text-slate-400">(<span x-text="picked.length"></span> of <span x-text="tracks.length"></span> interns)</span></p>
                        <label class="flex cursor-pointer items-center gap-2 text-[11px] font-semibold text-blue-700">
                            <input type="checkbox" :checked="picked.length === tracks.length" @change="toggleAll($event.target.checked)" class="rounded border-slate-300 text-blue-600">
                            Select all
                        </label>
                    </div>
                    <ul class="mt-2 max-h-40 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-2">
                        <template x-for="t in tracks" :key="t.id">
                            <li>
                                <label class="flex cursor-pointer items-center justify-between gap-2 rounded-md px-2 py-1.5 text-xs text-slate-700 hover:bg-slate-50">
                                    <span class="flex items-center gap-2">
                                        <input type="checkbox" :value="t.id" x-model.number="picked" class="rounded border-slate-300 text-blue-600">
                                        <span x-text="t.intern"></span>
                                    </span>
                                    <span class="text-[10px] text-slate-400"><span x-text="assignedHours(t)"></span> of <span x-text="totalHours"></span> h</span>
                                </label>
                            </li>
                        </template>
                    </ul>
                </div>

                <div class="mt-6 flex items-center gap-3 rounded-xl bg-blue-50 p-4">
                    <svg class="h-5 w-5 shrink-0 text-blue-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['calendar'] }}" /></svg>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-800">Standard OJT schedule</p>
                        <p class="text-[10px] text-slate-500">8 hours daily &middot; Monday to Friday &middot; 40 hours per week</p>
                    </div>
                </div>

                <div class="mt-5">
                    <label for="a-title" class="text-[11px] font-semibold text-slate-700">Task or milestone title</label>
                    <input id="a-title" type="text" x-model="form.title" x-ref="assignTitle" placeholder="e.g. Implement the reporting dashboard"
                           class="mt-2 w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>

                <div class="mt-4">
                    <label for="a-body" class="text-[11px] font-semibold text-slate-700">Instructions</label>
                    <textarea id="a-body" x-model="form.body" rows="3" placeholder="Describe the expected work and deliverables…"
                              class="mt-2 w-full resize-y rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"></textarea>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-4">
                    <div>
                        <label for="a-weeks" class="text-[11px] font-semibold text-slate-700">Number of weeks</label>
                        <select id="a-weeks" x-model.number="form.weeks"
                                class="mt-2 w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <template x-for="n in weekOptions()" :key="n">
                                <option :value="n" x-text="n + (n === 1 ? ' week' : ' weeks') + ' · ' + (n * hoursPerWeek) + ' hours'"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label for="a-proof" class="text-[11px] font-semibold text-slate-700">Required proof</label>
                        <select id="a-proof" x-model="form.proofType"
                                class="mt-2 w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <option value="file">File or link</option>
                            <option value="file_only">File upload only</option>
                            <option value="link_only">Link only</option>
                            <option value="none">No proof required</option>
                        </select>
                    </div>
                </div>

                <div class="mt-4 flex items-center justify-between rounded-lg bg-slate-50 px-4 py-3 text-[10px]">
                    <label class="flex cursor-pointer items-center gap-2 text-[11px] font-semibold text-slate-700">
                        <input type="checkbox" x-model="form.fixed" class="rounded border-slate-300 text-blue-600">
                        Fixed deadline <span class="font-normal text-slate-400">(interns cannot ask to move it)</span>
                    </label>
                </div>

                <div class="mt-3 flex items-center justify-between rounded-lg bg-slate-50 px-4 py-3 text-[10px]">
                    <span class="text-slate-400">Hours after assignment</span>
                    <span class="font-semibold text-slate-800"><span x-text="active ? assignedHours(active) + form.weeks * hoursPerWeek : 0"></span> of <span x-text="totalHours"></span> currently planned</span>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                    <button type="button" @click="closeAll()" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancel</button>
                    <button type="submit" :disabled="!form.title.trim()"
                            class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                        Assign weekly plan
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['arrow'] }}" /></svg>
                    </button>
                </div>
            </form>
        </div>

        {{-- ============ New track modal ============ --}}
        <div x-show="modal === 'track'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div x-show="modal === 'track'" x-transition.opacity @click="closeAll()" class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm"></div>

            <form x-show="modal === 'track'" x-transition.scale.95 @submit.prevent="submitTrack()"
                  class="relative max-h-[92vh] w-full max-w-[525px] overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-blue-600">New intern plan</p>
                        <h2 class="mt-2 text-xl text-slate-900">Create a task track</h2>
                    </div>
                    <button type="button" @click="closeAll()" aria-label="Close" class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-500 transition hover:bg-slate-200">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['close'] }}" /></svg>
                    </button>
                </div>

                <div class="mt-6 space-y-4">
                    <div>
                        <label for="t-intern" class="text-[11px] font-semibold text-slate-700">OJT intern</label>
                        <input id="t-intern" type="text" x-model="trackForm.intern" placeholder="Enter intern's full name"
                               class="mt-2 w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    </div>
                    <div>
                        <label for="t-name" class="text-[11px] font-semibold text-slate-700">Task track name</label>
                        <input id="t-name" type="text" x-model="trackForm.name" placeholder="e.g. Data Analytics"
                               class="mt-2 w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    </div>
                    <div>
                        <label for="t-dept" class="text-[11px] font-semibold text-slate-700">Department or team</label>
                        <input id="t-dept" type="text" x-model="trackForm.department" placeholder="e.g. Business Intelligence"
                               class="mt-2 w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    </div>
                </div>

                <div class="mt-4 flex items-center gap-3 rounded-xl bg-blue-50 p-4">
                    <svg class="h-5 w-5 shrink-0 text-blue-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['clock'] }}" /></svg>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-800"><span x-text="totalHours"></span>-hour OJT program</p>
                        <p class="text-[10px] text-slate-500">You can add different weekly plans after creating this track.</p>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                    <button type="button" @click="closeAll()" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancel</button>
                    <button type="submit" :disabled="!trackForm.intern.trim() || !trackForm.name.trim()"
                            class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                        Create task track
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['arrow'] }}" /></svg>
                    </button>
                </div>
            </form>
        </div>

        {{-- ============ Review proof modal ============ --}}
        <div x-show="modal === 'review'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div x-show="modal === 'review'" x-transition.opacity @click="closeAll()" class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm"></div>

            <div x-show="modal === 'review'" x-transition.scale.95
                 class="relative max-h-[92vh] w-full max-w-[525px] overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                <template x-if="reviewing && active">
                    <div>
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-blue-600">Proof of completion</p>
                                <h2 class="mt-2 text-xl text-slate-900">Review intern submission</h2>
                            </div>
                            <button type="button" @click="closeAll()" aria-label="Close" class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-500 transition hover:bg-slate-200">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['close'] }}" /></svg>
                            </button>
                        </div>

                        <div class="mt-6 flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-4">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-full text-[11px] font-semibold" :class="active.tone" x-text="initials(active.intern)"></span>
                                <div>
                                    <p class="text-xs font-semibold text-slate-900" x-text="active.intern"></p>
                                    <p class="text-[10px] text-slate-400"><span x-text="active.name"></span> &middot; Week <span x-text="weekNumber(reviewing)"></span></p>
                                </div>
                            </div>
                            <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-semibold text-amber-600">Submitted</span>
                        </div>

                        <div class="mt-5">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Assigned task</p>
                            <p class="mt-2 text-base text-slate-900" x-text="reviewing.title"></p>
                            <p class="mt-1 text-xs text-slate-500" x-text="reviewing.body"></p>
                        </div>

                        <div class="mt-4 flex items-center gap-4 rounded-xl border border-blue-100 bg-blue-50/60 p-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-600">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['paperclip'] }}" /></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[10px] text-slate-400">Submitted <span x-text="reviewing.submitted"></span></p>
                                <p class="truncate text-xs font-semibold text-slate-900" x-text="reviewing.proof"></p>
                                <p class="text-[10px] text-slate-400"><span x-text="reviewing.size"></span> &middot; Submission evidence</p>
                            </div>
                            <a href="#" class="shrink-0 text-xs font-semibold text-blue-600 hover:text-blue-800">Open proof</a>
                        </div>

                        <div class="mt-5">
                            <label for="r-notes" class="text-[11px] font-semibold text-slate-700">Supervisor notes</label>
                            <textarea id="r-notes" x-model="notes" rows="3" placeholder="Add feedback for the intern (optional)"
                                      class="mt-2 w-full resize-y rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"></textarea>
                        </div>

                        <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                            <button type="button" @click="decide('in_progress')" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Request revision</button>
                            <button type="button" @click="decide('approved')"
                                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-600/25 transition hover:bg-emerald-700">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['check'] }}" /></svg>
                                Approve &amp; credit <span x-text="hoursPerWeek"></span> hours
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <script>
        const ojtPost = (url, body = {}, method = 'POST') => fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) },
            body: method === 'DELETE' ? undefined : JSON.stringify(body),
        }).then(async r => {
            const j = await r.json().catch(() => ({}));
            if (!r.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors)[0][0] : 'Something went wrong. Please try again.'));
            return j;
        });
        document.addEventListener('alpine:init', () => {
            Alpine.data('assignTasks', () => ({
                tracks: @json($tracks),
                statusStyles: @json($statusStyles),
                totalHours: @json($totalHours),
                hoursPerWeek: @json($hoursPerWeek),

                activeId: {{ $tracks[0]['id'] ?? 'null' }},
                filter: 'all',
                modal: null, // assign | track | review
                picked: [],
                reviewing: null,
                notes: '',
                nextId: 1000,

                form: { title: '', body: '', weeks: 1, proofType: 'file', fixed: false },
                trackForm: { intern: '', name: '', department: '' },

                // ---- derived ----
                get active() {
                    return this.tracks.find(t => t.id === this.activeId) || null;
                },
                assignedHours(t) {
                    return t.weeks.length * this.hoursPerWeek;
                },
                approvedHours(t) {
                    return t.weeks.filter(w => w.status === 'approved').length * this.hoursPerWeek;
                },
                allAssignedHours() {
                    return this.tracks.reduce((sum, t) => sum + this.assignedHours(t), 0);
                },
                proofsToReview() {
                    return this.tracks.reduce((sum, t) => sum + t.weeks.filter(w => w.status === 'submitted').length, 0);
                },
                remainingHours() {
                    return this.active ? this.totalHours - this.assignedHours(this.active) : 0;
                },
                weekOptions() {
                    const max = Math.max(1, Math.min(8, Math.floor(this.remainingHours() / this.hoursPerWeek)));
                    return Array.from({ length: max }, (_, i) => i + 1);
                },
                visibleWeeks() {
                    if (!this.active) return [];
                    return this.active.weeks.filter(w => this.filter === 'all' || w.status === this.filter);
                },
                weekNumber(w) {
                    return this.active ? this.active.weeks.findIndex(x => x.id === w.id) + 1 : 0;
                },
                pct(part, whole) {
                    return whole ? Math.min(100, Math.round((part / whole) * 100)) : 0;
                },
                initials(name) {
                    return name.split(' ').filter(Boolean).slice(0, 2).map(p => p[0].toUpperCase()).join('');
                },

                // ---- actions ----
                select(id) {
                    this.activeId = id;
                    this.filter = 'all';
                },
                openAssignModal() {
                    if (!this.active) return;
                    this.form = { title: '', body: '', weeks: 1, proofType: 'file', fixed: false };
                    this.picked = [this.active.id];
                    this.modal = 'assign';
                    this.$nextTick(() => this.$refs.assignTitle && this.$refs.assignTitle.focus());
                },
                openTrackModal() {
                    this.trackForm = { intern: '', name: '', department: '' };
                    this.modal = 'track';
                },
                openReview(w) {
                    this.reviewing = w;
                    this.notes = '';
                    this.modal = 'review';
                },
                closeAll() {
                    this.modal = null;
                    this.reviewing = null;
                },
                toggleAll(on) {
                    this.picked = on ? this.tracks.map(t => t.id) : (this.active ? [this.active.id] : []);
                },
                submitAssign() {
                    if (!this.active || !this.form.title.trim() || !this.picked.length) return;
                    const first = this.picked[0];
                    ojtPost(@js(url('supervisor/assign')) + '/' + first, {
                        title: this.form.title.trim(), body: this.form.body.trim(),
                        weeks: this.form.weeks, proofType: this.form.proofType, fixed: this.form.fixed,
                        also: this.picked.slice(1),
                    }).then(res => {
                        Object.entries(res.results || {}).forEach(([id, weeks]) => {
                            const track = this.tracks.find(t => t.id === Number(id));
                            if (track) weeks.forEach(w => track.weeks.push(w));
                        });
                        this.filter = 'all';
                        this.closeAll();
                        if (res.skipped && res.skipped.length) {
                            alert('Not assigned to ' + res.skipped.join(', ') + ': it would go over their required OJT hours.');
                        }
                    }).catch(e => alert(e.message));
                },
                submitTrack() {
                    const tones = [
                        ['bg-blue-50 text-blue-600', 'bg-blue-500'],
                        ['bg-violet-50 text-violet-600', 'bg-violet-500'],
                        ['bg-emerald-50 text-emerald-600', 'bg-emerald-500'],
                        ['bg-amber-50 text-amber-600', 'bg-amber-500'],
                    ];
                    const [tone, bar] = tones[this.tracks.length % tones.length];
                    const track = {
                        id: ++this.nextId,
                        name: this.trackForm.name.trim(),
                        intern: this.trackForm.intern.trim(),
                        department: this.trackForm.department.trim() || 'General',
                        started: new Date().toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }),
                        tone, bar, weeks: [],
                    };
                    this.tracks.push(track);
                    this.select(track.id);
                    this.closeAll();
                },
                toggleFixed(w) {
                    ojtPost(@js(url('supervisor/assign/tasks')) + '/' + w.id + '/fixed', { fixed: !w.fixed }).then(res => {
                        w.fixed = res.fixed;
                    }).catch(e => alert(e.message));
                },
                removeWeek(w) {
                    ojtPost(@js(url('supervisor/assign/tasks')) + '/' + w.id, {}, 'DELETE').then(() => {
                        this.active.weeks = this.active.weeks.filter(x => x.id !== w.id);
                    }).catch(e => alert(e.message));
                },
                decide(status) {
                    if (!this.reviewing) return;
                    const w = this.reviewing;
                    ojtPost(@js(url('supervisor/assign/tasks')) + '/' + w.id + '/review', {
                        decision: status === 'approved' ? 'approved' : 'revision', feedback: this.notes,
                    }).then(res => {
                        w.status = res.status;
                        w.reviewNote = res.reviewNote;
                        this.closeAll();
                    }).catch(e => alert(e.message));
                },
            }));
        });
    </script>
</x-layouts.app>
@php
    $icons = [
        'briefcase' => 'M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 00-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0112 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 01-.673-.38m0 0A2.18 2.18 0 013 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 013.413-.387m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.894m7.5 0a48.667 48.667 0 00-7.5 0M12 12.75h.008v.008H12v-.008z',
        'building'  => 'M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21',
        'document'  => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
        'pin'       => 'M15 10.5a3 3 0 11-6 0 3 3 0 016 0zM19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z',
        'arrow'     => 'M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3',
        'close'     => 'M6 18L18 6M6 6l12 12',
        'upload'    => 'M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5',
        'funnel'    => 'M3 4.5h18M6 9h12M9.75 13.5h4.5',
        'chevron'   => 'M19.5 8.25l-7.5 7.5-7.5-7.5',
        'check'     => 'M4.5 12.75l6 6 9-13.5',
        'star'      => 'M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z',
    ];



@endphp

<x-layouts.app title="Companies">

    <div x-data="companyExplorer" @keydown.escape.window="closeAll()">

        {{-- Header --}}
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Internship opportunities</p>
                <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Explore companies</h1>
            </div>

            <button type="button" @click="showMyApplications()"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['document'] }}" /></svg>
                My applications
            </button>
        </div>

        {{-- Stat cards --}}
        <div class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-3">
            <div class="flex items-center gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['briefcase'] }}" /></svg>
                </span>
                <div>
                    <p class="text-xs text-slate-500">Available placements</p>
                    <p class="mt-1 text-2xl font-medium text-slate-900">45</p>
                    <p class="text-[11px] text-slate-400">Across {{ count($companies) }} partner companies</p>
                </div>
            </div>

            <div class="flex items-center gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['building'] }}" /></svg>
                </span>
                <div>
                    <p class="text-xs text-slate-500">Active partners</p>
                    <p class="mt-1 text-2xl font-medium text-slate-900">32</p>
                    <p class="text-[11px] text-slate-400">Verified by your coordinator</p>
                </div>
            </div>

            <div class="flex items-center gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['document'] }}" /></svg>
                </span>
                <div>
                    <p class="text-xs text-slate-500">Your applications</p>
                    <p class="mt-1 text-2xl font-medium text-slate-900" x-text="applications">0</p>
                    <p class="text-[11px] text-slate-400" x-text="applications ? 'Waiting for company response' : 'Start exploring opportunities'">Start exploring opportunities</p>
                </div>
            </div>
        </div>

        {{-- Section header + filter --}}
        <div class="mt-10 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="text-xl text-slate-900">Companies accepting interns</h2>
                <p class="mt-1.5 text-xs text-slate-400"><span x-text="visible().length"></span> opportunities match your search</p>
            </div>

            <input type="search" x-model.debounce.150ms="search" placeholder="Search company, industry or city" aria-label="Search companies"
                   class="w-64 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">

            <div class="relative" @click.outside="menu = false">
                <button type="button" @click="menu = !menu"
                        class="inline-flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">
                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['funnel'] }}" /></svg>
                    <span x-text="mode === 'All' ? 'All work modes' : mode">All work modes</span>
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['chevron'] }}" /></svg>
                </button>

                <ul x-show="menu" x-cloak x-transition.opacity
                    class="absolute right-0 z-20 mt-2 w-44 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 shadow-lg">
                    @foreach ($modes as $m)
                        <li>
                            <button type="button" @click="mode = '{{ $loop->first ? 'All' : $m }}'; menu = false"
                                    :class="mode === '{{ $loop->first ? 'All' : $m }}' ? 'bg-blue-50 font-semibold text-blue-700' : 'text-slate-600 hover:bg-slate-50'"
                                    class="block w-full px-4 py-2.5 text-left text-xs">
                                {{ $m }}
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Company cards --}}
        <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($companies as $c)
                <article x-show="visible().some(v => v.id === {{ $c['id'] }})"
                         class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                    <div class="flex items-start justify-between">
                        <span class="flex h-12 w-12 items-center justify-center rounded-xl text-sm font-semibold {{ $c['tone'] }}">{{ $c['initials'] }}</span>
                        <span class="rounded-full border border-slate-200 px-3 py-1 text-[11px] text-slate-500">{{ $c['mode'] }}</span>
                    </div>

                    <h3 class="mt-5 text-lg text-slate-900">{{ $c['name'] }}</h3>
                    <p class="mt-1 text-sm text-slate-400">{{ $c['industry'] }}</p>

                    <div class="mt-5 flex items-center gap-4 text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['pin'] }}" /></svg>
                            {{ $c['city'] }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4 text-amber-400" fill="currentColor" viewBox="0 0 24 24"><path d="{{ $icons['star'] }}" /></svg>
                            {{ $c['ratingCount'] ? number_format($c['rating'], 1) : '—' }}
                        </span>
                    </div>

                    <div class="mt-auto flex items-end justify-between border-t border-slate-100 pt-5 mt-6">
                        <div>
                            <p class="text-lg font-semibold leading-none text-slate-900">{{ $c['slots'] }}</p>
                            <p class="mt-1 text-[10px] text-slate-400">open slots</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button" @click="openCompany({{ $c['id'] }})"
                                    class="text-xs font-semibold text-slate-500 transition hover:text-blue-700">View</button>
                            <template x-if="applied({{ $c['id'] }})">
                                <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-[11px] font-semibold capitalize text-emerald-700" x-text="'Applied · ' + applied({{ $c['id'] }})"></span>
                            </template>
                            @if (! $placedAt)
                            <template x-if="!applied({{ $c['id'] }}) && {{ $c['slots'] }} <= 0">
                                <span class="rounded-full bg-slate-100 px-3 py-1.5 text-[11px] font-semibold text-slate-500">No open slots</span>
                            </template>
                            <template x-if="!applied({{ $c['id'] }}) && {{ $c['slots'] }} > 0">
                                <button type="button" @click="openCompany({{ $c['id'] }}); openApply()"
                                        class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow shadow-blue-600/25 transition hover:bg-blue-700">Apply</button>
                            </template>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <p x-show="visible().length === 0" x-cloak class="py-16 text-center text-sm text-slate-400">
            No companies match this work mode.
        </p>

        {{-- Company details slide-over --}}
        <div x-show="panel" x-cloak class="fixed inset-0 z-40">
            <div x-show="panel" x-transition.opacity @click="closeAll()" class="absolute inset-0 bg-slate-900/30 backdrop-blur-sm"></div>

            <aside x-show="panel"
                   x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                   x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
                   class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col overflow-y-auto bg-white p-8 shadow-2xl sm:max-w-lg">

                <button type="button" @click="closeAll()" aria-label="Close"
                        class="absolute right-6 top-6 flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['close'] }}" /></svg>
                </button>

                <span class="flex h-16 w-16 items-center justify-center rounded-2xl text-lg font-semibold" :class="company.tone" x-text="company.initials"></span>

                <p class="mt-6 text-xs font-semibold uppercase tracking-wide text-blue-600">Partner company</p>
                <h2 class="mt-2 text-2xl font-normal tracking-tight text-slate-900" x-text="company.name"></h2>
                <p class="mt-2 text-base text-slate-400" x-text="company.industry"></p>

                <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 border-b border-slate-100 pb-6 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['pin'] }}" /></svg>
                        <span x-text="company.city"></span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['briefcase'] }}" /></svg>
                        <span x-text="company.mode"></span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="h-4 w-4 text-amber-400" fill="currentColor" viewBox="0 0 24 24"><path d="{{ $icons['star'] }}" /></svg>
                        <span x-text="company.ratingCount ? company.rating.toFixed(1) + ' rating (' + company.ratingCount + ')' : 'Not rated yet'"></span>
                    </span>
                </div>

                <h3 class="mt-6 text-base font-medium text-slate-900">About the placement</h3>
                <p class="mt-3 text-sm leading-relaxed text-slate-500" x-text="company.about"></p>

                <template x-if="company.reviews.length">
                    <div>
                        <h3 class="mt-7 text-base font-medium text-slate-900">What previous interns said</h3>
                        <ul class="mt-3 space-y-3">
                            <template x-for="(r, i) in company.reviews" :key="i">
                                <li class="rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                                    <p class="text-sm font-semibold text-amber-500"><span x-text="'★'.repeat(r.score)"></span><span class="text-slate-200" x-text="'★'.repeat(5 - r.score)"></span></p>
                                    <p class="mt-1 text-sm text-slate-600" x-text="r.comment"></p>
                                    <p class="mt-1 text-[11px] text-slate-400" x-text="r.when + ' intern'"></p>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>

                <h3 class="mt-7 text-base font-medium text-slate-900">What you can work on</h3>
                <div class="mt-3 flex flex-wrap gap-2">
                    <template x-for="tag in company.focus" :key="tag">
                        <span class="rounded-lg bg-blue-50/70 px-3 py-1.5 text-xs text-slate-600" x-text="tag"></span>
                    </template>
                </div>

                <div class="mt-7 flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50/60 px-5 py-4">
                    <div>
                        <p class="text-sm font-semibold text-slate-900" x-text="company.slots + ' slots available'"></p>
                        <p class="mt-0.5 text-[11px] text-slate-400" x-text="company.slots > 0 ? 'Applications are open' : 'This company is full'"></p>
                    </div>
                    <span class="h-2.5 w-2.5 rounded-full ring-4" :class="company.slots > 0 ? 'bg-emerald-500 ring-emerald-100' : 'bg-slate-300 ring-slate-100'"></span>
                </div>

                <p x-show="company.applied" x-cloak class="mt-5 rounded-xl bg-emerald-50 px-4 py-3 text-center text-sm font-semibold text-emerald-700" x-text="company.applied === 'declined' ? 'Your application was declined' : (company.applied === 'approved' ? 'Your application was approved' : 'Application pending. The company will reply here.')"></p>
                @if (! $placedAt)
                <p x-show="!company.applied && company.slots <= 0" x-cloak class="mt-5 rounded-xl bg-slate-100 px-4 py-3 text-center text-sm font-semibold text-slate-500">No open slots at this company</p>
                    <button type="button" x-show="!company.applied && company.slots > 0" @click="openApply()"
                        class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3.5 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700">
                    Apply to this company
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['arrow'] }}" /></svg>
                </button>
                @else
                    <p class="mt-5 rounded-xl bg-emerald-50 px-4 py-3 text-center text-sm font-semibold text-emerald-700">You are assigned to {{ $placedAt }}</p>
                @endif

                @unless ($placedAt)
                <p class="mt-4 text-center text-[11px] leading-relaxed text-slate-400">
                    Your profile and submitted documents will be shared with the company and your OJT coordinator.
                </p>
                @endunless
            </aside>
        </div>

        {{-- Apply modal (step 2) --}}
        <div x-show="modal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div x-show="modal" x-transition.opacity @click="modal = false" class="absolute inset-0 bg-slate-900/40"></div>

            <div x-show="modal" x-transition
                 class="relative max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white shadow-2xl">

                <header class="flex items-center justify-between gap-4 border-b border-slate-100 px-6 py-5">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl text-xs font-semibold" :class="company.tone" x-text="company.initials"></span>
                        <div>
                            <p class="text-[11px] text-slate-400">Apply for internship</p>
                            <h3 class="text-base font-medium text-slate-900" x-text="company.name"></h3>
                        </div>
                    </div>
                    <button type="button" @click="modal = false" aria-label="Close"
                            class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['close'] }}" /></svg>
                    </button>
                </header>

                {{-- Steps --}}
                <div class="flex items-center gap-4 border-b border-slate-100 bg-slate-50/70 px-6 py-3.5 text-xs font-medium">
                    <span class="inline-flex items-center gap-2 text-emerald-600">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500 text-white">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['check'] }}" /></svg>
                        </span>
                        Company selected
                    </span>
                    <span class="h-px flex-1 bg-slate-200"></span>
                    <span class="inline-flex items-center gap-2 text-blue-600">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full border-2 border-blue-600 bg-white text-[11px] font-semibold">2</span>
                        Submit requirements
                    </span>
                </div>

                <div class="space-y-5 px-6 py-6">
                    <div class="flex items-start gap-3 rounded-xl bg-blue-50 px-4 py-3.5">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['document'] }}" /></svg>
                        <div>
                            <p class="text-sm font-semibold text-blue-700">Complete your application</p>
                            <p class="mt-0.5 text-xs text-slate-500">Upload clear, final copies. Accepted formats are PDF, DOC, and DOCX.</p>
                        </div>
                    </div>

                    @foreach ([['key' => 'intent', 'label' => 'Letter of intent'], ['key' => 'letter', 'label' => 'Application letter']] as $f)
                        <div>
                            <div class="mb-2 flex items-center gap-2">
                                <label class="text-sm font-medium text-slate-800">{{ $f['label'] }}</label>
                                <span class="rounded bg-rose-50 px-1.5 py-0.5 text-[10px] text-rose-600">Required</span>
                            </div>

                            <label @dragover.prevent="drag = '{{ $f['key'] }}'" @dragleave.prevent="drag = ''"
                                   @drop.prevent="drag = ''; setFile('{{ $f['key'] }}', $event.dataTransfer.files[0])"
                                   :class="drag === '{{ $f['key'] }}' ? 'border-blue-500 bg-blue-50' : (files.{{ $f['key'] }} ? 'border-emerald-300 bg-emerald-50/50' : 'border-slate-300 bg-slate-50/40 hover:bg-slate-50')"
                                   class="flex cursor-pointer items-center gap-4 rounded-xl border border-dashed px-5 py-5 transition">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-blue-600 shadow-sm">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['upload'] }}" /></svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-800"
                                       x-text="files.{{ $f['key'] }} ? files.{{ $f['key'] }} : 'Choose a file or drag it here'">Choose a file or drag it here</p>
                                    <p class="mt-0.5 text-[11px] text-slate-400">PDF, DOC, or DOCX &middot; Max 10 MB</p>
                                </div>
                                <input type="file" class="sr-only" accept=".pdf,.doc,.docx"
                                       @change="setFile('{{ $f['key'] }}', $event.target.files[0])">
                            </label>
                        </div>
                    @endforeach

                    <div>
                        <label class="text-sm font-medium text-slate-800">Message to the company <span class="font-normal text-slate-400">Optional</span></label>
                        <textarea x-model="message" rows="3" placeholder="Share a short note about why you're interested in this placement..."
                                  class="mt-2 w-full resize-y rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-700 placeholder:text-slate-300 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"></textarea>
                    </div>

                    <p x-show="error" x-cloak class="text-xs text-rose-600" x-text="error"></p>
                </div>

                <footer class="flex justify-end gap-3 border-t border-slate-100 px-6 py-5">
                    <button type="button" @click="modal = false"
                            class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancel</button>
                    <button type="button" @click="submit()"
                            class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700">
                        Submit application
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['arrow'] }}" /></svg>
                    </button>
                </footer>
            </div>
        </div>

        {{-- My applications --}}
        <div x-show="appsModal" x-cloak x-transition.opacity
             class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/40 p-4"
             @click.self="appsModal = false">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-medium text-slate-900">My applications</h3>
                    <button type="button" @click="appsModal = false" class="text-slate-400 hover:text-slate-600">&#10005;</button>
                </div>
                <p x-show="!myApps.length" class="mt-6 rounded-xl bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">You have no submitted applications yet.</p>
                <ul class="mt-4 max-h-96 space-y-3 overflow-y-auto">
                    <template x-for="(a, i) in myApps" :key="i">
                        <li class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                            <div>
                                <p class="text-sm font-semibold text-slate-900" x-text="a.company"></p>
                                <p class="mt-0.5 text-[11px] text-slate-400" x-text="'Sent ' + a.sent + (a.decided ? ' · Decided ' + a.decided : '')"></p>
                            </div>
                            <span class="rounded-full px-3 py-1 text-xs font-semibold capitalize"
                                  :class="{'bg-amber-50 text-amber-600': a.status === 'pending','bg-emerald-50 text-emerald-600': a.status === 'approved','bg-rose-50 text-rose-600': a.status === 'declined'}"
                                  x-text="a.status"></span>
                        </li>
                    </template>
                </ul>
            </div>
        </div>

        {{-- Toast --}}
        <div x-show="toast" x-cloak x-transition
             class="fixed bottom-6 left-1/2 z-[70] flex -translate-x-1/2 items-center gap-3 rounded-xl bg-slate-900 px-4 py-3 text-xs font-medium text-white shadow-2xl">
            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['check'] }}" /></svg>
            </span>
            <span x-text="toast"></span>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('companyExplorer', () => ({
                companies: @json($companies),
                mode: 'All',
                search: '',
                menu: false,
                currentId: @json($companies[0]['id'] ?? null),
                fileObjs: {},
                sending: false,
                panel: false,
                modal: false,
                files: { intent: '', letter: '' },
                message: '',
                drag: '',
                error: '',
                applications: @json($pendingCount),
                myApps: @json($myApplications),
                appsModal: false,
                toast: '',
                toastTimer: null,

                get company() {
                    return this.companies.find(c => c.id === this.currentId) || this.companies[0] || { id: 0, name: '', initials: '', tone: '', industry: '', city: '', mode: '', rating: 0, ratingCount: 0, reviews: [], slots: 0, about: '', focus: [], applied: null };
                },
                applied(id) {
                    return (this.companies.find(c => c.id === id) || {}).applied || null;
                },
                visible() {
                    const words = this.search.toLowerCase().split(/\s+/).filter(Boolean);
                    return this.companies.filter(c => (this.mode === 'All' || c.mode === this.mode)
                        && words.every(w => [c.name, c.industry, c.city].some(v => String(v || '').toLowerCase().includes(w))));
                },
                openCompany(id) {
                    this.currentId = id;
                    this.panel = true;
                },
                openApply() {
                    this.files = { intent: '', letter: '' };
                    this.message = '';
                    this.error = '';
                    this.modal = true;
                },
                setFile(key, file) {
                    if (!file) return;
                    this.files[key] = file.name;
                    this.fileObjs[key] = file;
                    this.error = '';
                },
                submit() {
                    if (!this.files.intent || !this.files.letter) {
                        this.error = 'Please upload both required documents before submitting.';
                        return;
                    }
                    if (this.sending) return;
                    this.sending = true;
                    const company = this.company;
                    const body = new FormData();
                    body.append('intent', this.fileObjs.intent);
                    body.append('letter', this.fileObjs.letter);
                    body.append('message', this.message);
                    fetch(@js(url('student/companies')) + '/' + company.id + '/apply', {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) },
                        body,
                    }).then(async r => {
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors)[0][0] : 'Could not send your application.'));
                        company.applied = 'pending';
                        this.applications++;
                        this.myApps.unshift({ company: company.name, status: 'pending', sent: new Date().toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' }), decided: null });
                        this.modal = false;
                        this.panel = false;
                        this.notify('Application sent to ' + company.name + '.');
                    }).catch(e => { this.error = e.message; }).finally(() => { this.sending = false; });
                },
                showMyApplications() {
                    this.appsModal = true;
                },
                closeAll() {
                    if (this.appsModal) { this.appsModal = false; return; }
                    if (this.modal) { this.modal = false; return; }
                    this.panel = false;
                    this.menu = false;
                },
                notify(text) {
                    this.toast = text;
                    clearTimeout(this.toastTimer);
                    this.toastTimer = setTimeout(() => { this.toast = ''; }, 3500);
                },
            }));
        });
    </script>
</x-layouts.app>
@php
    $icons = [
        'users'    => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
        'document' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
        'check'    => 'M4.5 12.75l6 6 9-13.5',
        'chart'    => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
        'mail'     => 'M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75',
        'phone'    => 'M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z',
        'download' => 'M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3',
        'close'    => 'M6 18L18 6M6 6l12 12',
        'chevron'  => 'M8.25 4.5l7.5 7.5-7.5 7.5',
    ];


    $tabs = ['pending' => 'Pending review', 'approved' => 'Approved', 'declined' => 'Declined', 'all' => 'All applications'];
@endphp

<x-layouts.app title="Applications">

    <div x-data="applicationReview" @keydown.escape.window="panel = false">

        {{-- Header --}}
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Application review</p>
                <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Intern applications</h1>
            </div>

            <button type="button" @click="tab = 'pending'"
                    class="inline-flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['users'] }}" /></svg>
                Review queue
                <span class="rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-600" x-text="count('pending')">0</span>
            </button>
        </div>

        {{-- Stat cards --}}
        <div class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-3">
            <div class="flex items-center gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['document'] }}" /></svg>
                </span>
                <div>
                    <p class="text-xs text-slate-500">Pending review</p>
                    <p class="mt-1 text-2xl font-medium text-slate-900" x-text="count('pending')">0</p>
                    <p class="text-[11px] text-slate-400">Requires your decision</p>
                </div>
            </div>

            <div class="flex items-center gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['check'] }}" /></svg>
                </span>
                <div>
                    <p class="text-xs text-slate-500">Approved interns</p>
                    <p class="mt-1 text-2xl font-medium text-slate-900" x-text="count('approved')">0</p>
                    <p class="text-[11px] text-slate-400">For the current placement cycle</p>
                </div>
            </div>

            <div class="flex items-center gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['chart'] }}" /></svg>
                </span>
                <div>
                    <p class="text-xs text-slate-500">Available slots</p>
                    <p class="mt-1 text-2xl font-medium text-slate-900" x-text="totalSlots">12</p>
                    <p class="text-[11px] text-slate-400"><span x-text="count('approved')"></span> of <span x-text="totalSlots"></span> currently filled</p>
                </div>
            </div>
        </div>

        {{-- Recent applications --}}
        <section class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="flex flex-wrap items-center justify-between gap-4 p-6">
                <div>
                    <h2 class="text-lg text-slate-900">Recent applications</h2>
                    <p class="mt-1 text-xs text-slate-400"><span x-text="rows().length"></span> students shown</p>
                </div>

                <div class="inline-flex gap-1 rounded-xl bg-slate-100 p-1">
                    @foreach ($tabs as $key => $label)
                        <button type="button" @click="tab = '{{ $key }}'"
                                :class="tab === '{{ $key }}' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                                class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-medium transition">
                            {{ $label }}
                            @if ($key === 'pending')
                                <span class="rounded-full bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-600" x-text="count('pending')">0</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </header>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left">
                    <thead class="border-y border-slate-100 bg-slate-50/70">
                        <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            <th class="px-6 py-3.5">Student</th>
                            <th class="px-6 py-3.5">Program</th>
                            <th class="px-6 py-3.5">Submitted</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="a in rows()" :key="a.id">
                            <tr @click="open(a.id)" class="cursor-pointer transition hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-[11px] font-bold" :class="a.tone" x-text="a.initials"></span>
                                        <div>
                                            <p class="text-sm font-semibold text-slate-900" x-text="a.name"></p>
                                            <p class="text-[11px] text-slate-400" x-text="a.year"></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-600" x-text="a.program"></td>
                                <td class="px-6 py-4 text-xs text-slate-500" x-text="a.submitted"></td>
                                <td class="px-6 py-4">
                                    <span class="rounded-full px-3 py-1 text-[11px] font-medium" :class="badge(a.status)" x-text="label(a.status)"></span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600">
                                        <span x-text="a.status === 'pending' ? 'Review' : 'View'"></span>
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['chevron'] }}" /></svg>
                                    </span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <p x-show="rows().length === 0" x-cloak class="px-6 py-14 text-center text-sm text-slate-400">
                No applications in this view.
            </p>
        </section>

        {{-- Review slide-over --}}
        <div x-show="panel" x-cloak class="fixed inset-0 z-40">
            <div x-show="panel" x-transition.opacity @click="panel = false" class="absolute inset-0 bg-slate-900/30 backdrop-blur-sm"></div>

            <aside x-show="panel"
                   x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                   x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
                   class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col overflow-y-auto bg-white p-8 shadow-2xl sm:max-w-lg">

                <button type="button" @click="panel = false" aria-label="Close"
                        class="absolute right-6 top-6 flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['close'] }}" /></svg>
                </button>

                <span class="flex h-16 w-16 items-center justify-center rounded-full text-lg font-semibold" :class="app.tone" x-text="app.initials"></span>

                <p class="mt-6 text-xs font-semibold uppercase tracking-wide text-blue-600">Intern application</p>
                <h2 class="mt-2 text-2xl font-normal tracking-tight text-slate-900" x-text="app.name"></h2>
                <p class="mt-2 text-base text-slate-400"><span x-text="app.program"></span> &middot; <span x-text="app.year"></span></p>

                <div class="mt-5 space-y-2.5 border-b border-slate-100 pb-6 text-xs text-slate-500">
                    <p class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['mail'] }}" /></svg>
                        <span x-text="app.email"></span>
                    </p>
                    <p class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['phone'] }}" /></svg>
                        <span x-text="app.phone"></span>
                    </p>
                </div>

                {{-- Submitted requirements --}}
                <div class="mt-6 flex items-center justify-between">
                    <h3 class="text-base font-medium text-slate-900">Submitted requirements</h3>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-medium text-emerald-600"
                          x-text="app.files.length + ' of ' + app.files.length + ' complete'"></span>
                </div>

                <ul class="mt-4 space-y-3">
                    <template x-for="f in app.files" :key="f.name">
                        <li class="flex items-center gap-4 rounded-xl border border-slate-200 px-4 py-3.5">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['document'] }}" /></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-slate-900" x-text="f.label"></p>
                                <a :href="f.url" target="_blank" class="mt-0.5 block truncate text-[10px] font-semibold text-blue-600 hover:text-blue-800" x-text="f.name"></a>
                            </div>
                            <button type="button" aria-label="Download" class="text-slate-400 transition hover:text-blue-600">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['download'] }}" /></svg>
                            </button>
                        </li>
                    </template>
                </ul>

                {{-- Student message --}}
                <h3 class="mt-7 text-base font-medium text-slate-900">Student message</h3>
                <blockquote class="mt-3 rounded-r-xl border-l-4 border-blue-500 bg-slate-50 px-4 py-3.5 text-sm leading-relaxed text-slate-500">
                    &ldquo;<span x-text="app.message"></span>&rdquo;
                </blockquote>

                {{-- Skills --}}
                <h3 x-show="app.skills.length" class="mt-7 text-base font-medium text-slate-900">Relevant skills</h3>
                <div class="mt-3 flex flex-wrap gap-2">
                    <template x-for="s in app.skills" :key="s">
                        <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs text-slate-600" x-text="s"></span>
                    </template>
                </div>

                {{-- Status + decision --}}
                <div class="mt-7 flex items-center justify-between rounded-xl px-4 py-3.5 text-xs" :class="statusBar(app.status)">
                    <span class="opacity-80">Current status</span>
                    <span class="text-sm font-semibold" x-text="label(app.status)"></span>
                </div>

                <div x-show="app.status === 'pending'" class="mt-4 grid grid-cols-2 gap-3">
                    <button type="button" @click="decide('declined')"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-rose-200 bg-white px-4 py-3.5 text-sm font-semibold text-rose-600 transition hover:bg-rose-50">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['close'] }}" /></svg>
                        Decline
                    </button>
                    <button type="button" @click="decide('approved')"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3.5 text-sm font-semibold text-white shadow-lg shadow-emerald-600/25 transition hover:bg-emerald-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['check'] }}" /></svg>
                        Approve intern
                    </button>
                </div>

                <button type="button" x-show="app.status !== 'pending'" x-cloak @click="app.status = 'pending'"
                        class="mt-4 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    Move back to pending review
                </button>

                <p class="mt-4 text-center text-[11px] leading-relaxed text-slate-400">
                    The student and OJT coordinator will be notified of your decision.
                </p>
            </aside>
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
            Alpine.data('applicationReview', () => ({
                apps: @json($applications),
                totalSlots: @json($totalSlots),
                filled: @json($filledSlots),
                tab: 'pending',
                panel: false,
                currentId: @json($applications[0]['id'] ?? null),
                toast: '',
                timer: null,

                get app() {
                    return this.apps.find(a => a.id === this.currentId) || this.apps[0] || { name: '', program: '', year: '', email: '', phone: '', files: [], skills: [], message: '', status: 'pending', initials: '', tone: '', submitted: '' };
                },
                count(status) {
                    return this.apps.filter(a => a.status === status).length;
                },
                rows() {
                    return this.apps.filter(a => this.tab === 'all' || a.status === this.tab);
                },
                open(id) {
                    this.currentId = id;
                    this.panel = true;
                },
                decide(status) {
                    const app = this.app, name = app.name;
                    ojtPost(@js(url('supervisor/applications')) + '/' + app.id, { status }).then(res => {
                        app.status = res.status;
                        this.panel = false;
                        this.notify(status === 'approved' ? name + ' was approved as an intern.' : name + "'s application was declined.");
                    }).catch(e => { if (e.message) this.notify(e.message); });
                },
                label(status) {
                    return { pending: 'Pending review', approved: 'Approved', declined: 'Declined' }[status];
                },
                badge(status) {
                    return {
                        pending: 'bg-amber-50 text-amber-700',
                        approved: 'bg-emerald-50 text-emerald-700',
                        declined: 'bg-rose-50 text-rose-700',
                    }[status];
                },
                statusBar(status) {
                    return {
                        pending: 'bg-amber-50 text-amber-700',
                        approved: 'bg-emerald-50 text-emerald-700',
                        declined: 'bg-rose-50 text-rose-700',
                    }[status];
                },
                notify(text) {
                    this.toast = text;
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => { this.toast = ''; }, 3500);
                },
            }));
        });
    </script>
</x-layouts.app>
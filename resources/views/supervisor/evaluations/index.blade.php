@php
    $icons = [
        'clock'    => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'check'    => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'star'     => 'M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z',
        'calendar' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
    ];




    $outcomes    = \App\Support\EvaluationCriteria::OUTCOMES;
    $suitability = \App\Support\EvaluationCriteria::SUITABILITY;
    $hire        = \App\Support\EvaluationCriteria::HIRE;
@endphp

<x-layouts.app title="Evaluate interns">

    <div x-data="internEvaluator">

        {{-- Header --}}
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Supervisor workspace</p>
                <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Evaluate interns</h1>
            </div>

            <div class="flex items-center gap-2 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-sm">
                @foreach (['Mid-term'] as $p)
                    <button type="button" @click="period = '{{ $p }}'"
                            :class="period === '{{ $p }}' ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'text-slate-500 hover:bg-slate-50'"
                            class="rounded-xl px-4 py-2 text-sm font-semibold transition">{{ $p }}</button>
                @endforeach
            </div>
        </div>

        {{-- Stat cards --}}
        <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
            <div class="flex items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <p class="text-xs text-slate-500">Awaiting evaluation</p>
                    <p class="mt-2 text-2xl font-medium text-slate-900" x-text="remaining()">0</p>
                    <p class="mt-1 text-[11px] text-slate-400">Interns not yet submitted</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['clock'] }}" /></svg>
                </span>
            </div>

            <div class="flex items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <p class="text-xs text-slate-500">Submitted</p>
                    <p class="mt-2 text-2xl font-medium text-slate-900" x-text="interns.length - remaining()">0</p>
                    <p class="mt-1 text-[11px] text-slate-400">Sent to the coordinator</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['check'] }}" /></svg>
                </span>
            </div>

            <div class="flex items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <p class="text-xs text-slate-500">Average score given</p>
                    <p class="mt-2 text-2xl font-medium text-slate-900">4.5</p>
                    <p class="mt-1 text-[11px] text-slate-400">Out of 5.0</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['star'] }}" /></svg>
                </span>
            </div>

            <div class="flex items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <p class="text-xs text-slate-500">Next deadline</p>
                    <p class="mt-2 text-2xl font-medium text-slate-900">Nov 20</p>
                    <p class="mt-1 text-[11px] text-slate-400">Mid-term evaluations</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['calendar'] }}" /></svg>
                </span>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-[340px_1fr]">

            {{-- Intern list --}}
            <section class="self-start overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="border-b border-slate-100 p-6">
                    <h2 class="text-lg text-slate-900">Your interns</h2>
                </header>

                <ul class="divide-y divide-slate-100">
                    @foreach ($interns as $i)
                        <li>
                            <button type="button" @click="select({{ $i['id'] }})"
                                    :class="current === {{ $i['id'] }} ? 'bg-blue-50/60' : 'hover:bg-slate-50/70'"
                                    class="flex w-full items-center gap-3 px-6 py-4 text-left transition">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $i['tone'] }}">{{ $i['initials'] }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-slate-900">{{ $i['name'] }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $i['program'] }} &middot; {{ $i['hours'] }} of {{ $i['requiredHours'] }} h{{ $i['locked'] ? ' · not open yet' : '' }}</p>
                                </div>
                                <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-[10px] font-semibold"
                                      :class="badgeClass({{ $i['id'] }})"
                                      x-text="badgeLabel({{ $i['id'] }})"></span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Evaluation form --}}
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 p-6">
                    <div class="flex items-center gap-4">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-sm font-bold text-blue-700" x-text="intern.initials"></span>
                        <div>
                            <h2 class="text-lg text-slate-900"><a :href="intern.profileUrl" class="hover:text-blue-700 hover:underline" x-text="intern.name"></a></h2>
                            <p class="text-xs text-slate-400">
                                <span x-text="intern.studentNo"></span> &middot; <span x-text="intern.program"></span> &middot; {{ $company->name }} &middot;
                                <span x-text="period"></span> evaluation
                            </p>
                        </div>
                    </div>

                    <div class="text-right">
                        <p class="text-[11px] text-slate-400">Average score</p>
                        <p class="text-2xl font-semibold text-blue-600" x-text="average"></p>
                    </div>
                </header>

                {{-- Evaluation opens only after the intern has completed the required hours --}}
                <div x-show="intern.locked" x-cloak class="m-6 rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
                    <p class="font-semibold">Evaluation opens when the intern completes the required hours.</p>
                    <p class="mt-1">
                        <span x-text="intern.name"></span> has <span class="font-semibold" x-text="intern.hours"></span> of
                        <span class="font-semibold" x-text="intern.requiredHours"></span> hours verified, <span class="font-semibold" x-text="intern.hoursLeft"></span> hours to go.
                    </p>
                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-amber-100"><div class="h-full rounded-full bg-amber-400" :style="'width:' + Math.min(100, Math.round(intern.hours / Math.max(1, intern.requiredHours) * 100)) + '%'"></div></div>
                </div>

                <div x-show="! intern.locked">

                {{-- Submitted banner --}}
                <div x-show="form.status === 'submitted'" x-cloak
                     class="mx-6 mt-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <span x-show="!form.signed">Evaluation submitted to the coordinator. Sign it with your PNPKI certificate, or just export it as a PDF.</span>
                    <span x-show="form.signed">
                        Signed by <strong x-text="form.signer"></strong> on <span x-text="form.signedAt"></span>.
                    </span>

                    <div class="flex items-center gap-4">
                        <button type="button" x-show="!form.signed" @click="openSign()"
                                class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-800">
                            Sign with PNPKI
                        </button>
                        <a x-show="form.signed" :href="form.signedUrl" target="_blank" class="text-xs font-semibold underline">Open signed PDF</a>
                        <button type="button" x-show="!form.signed" @click="form.status = 'draft'" class="text-xs font-semibold underline">Edit</button>
                    </div>
                </div>

                <div class="space-y-8 p-6">
                    <template x-for="sec in sections" :key="sec.key">
                        <div>
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-900">
                                    <span x-text="sec.label"></span> <span class="text-blue-600" x-text="'(' + sec.weight + '%)'"></span>
                                </h3>
                                <p class="text-xs text-slate-500">Average rating:
                                    <strong class="text-slate-900" x-text="sectionAvg(sec)"></strong>
                                </p>
                            </div>

                            <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200">
                                <table class="w-full min-w-[640px] text-left text-sm">
                                    <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                                        <tr>
                                            <th class="px-4 py-2.5 font-semibold" x-text="sec.column"></th>
                                            <th class="px-3 py-2.5 font-semibold">Period</th>
                                            <th class="px-3 py-2.5 font-semibold">Student outcome</th>
                                            <th class="px-3 py-2.5 font-semibold">Rating (5 highest, 1 lowest)</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <template x-for="it in sec.items" :key="it.key">
                                            <tr>
                                                <td class="px-4 py-3 text-slate-700" x-text="it.label"></td>
                                                <td class="px-3 py-3">
                                                    <input type="text" maxlength="40" x-model="form.periods[it.key]" :disabled="locked" placeholder="e.g. Oct–Nov"
                                                           class="w-28 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 disabled:bg-slate-50">
                                                </td>
                                                <td class="px-3 py-3">
                                                    <select x-model="form.outcomes[it.key]" @change="outcomeChanged(it.key)" :disabled="locked"
                                                            class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 disabled:bg-slate-50">
                                                        <option value="">Select…</option>
                                                        @foreach ($outcomes as $v => $l)
                                                            <option value="{{ $v }}">{{ $l }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td class="px-3 py-3">
                                                    <div class="flex gap-1">
                                                        @foreach (range(1, 5) as $n)
                                                            <button type="button" @click="rate(it.key, {{ $n }})"
                                                                    :disabled="locked || form.outcomes[it.key] === 'na'"
                                                                    :class="form.ratings[it.key] === {{ $n }} ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'bg-slate-100 text-slate-500 hover:bg-slate-200'"
                                                                    class="h-8 w-8 rounded-lg text-xs font-semibold transition disabled:cursor-not-allowed disabled:opacity-40">{{ $n }}</button>
                                                        @endforeach
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>

                            <label class="mt-3 block text-xs font-semibold text-slate-700">Comment(s)</label>
                            <textarea x-model="form.comments[sec.key]" :disabled="locked" rows="2" maxlength="1000"
                                      class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 disabled:bg-slate-50"></textarea>
                        </div>
                    </template>

                    <p class="text-[11px] text-slate-400">Outcome: Skilled, Passed, Not Suited or N/A (a row marked N/A is not rated). Rating: 5 = highest, 1 = lowest.</p>

                    {{-- Suitability --}}
                    <div>
                        <p class="text-sm font-semibold text-slate-900">How well do you think is this student suited for the type of work that he/she performed during the internship?</p>
                        <div class="mt-2 grid gap-3 sm:grid-cols-3 xl:grid-cols-5">
                            @foreach ($suitability as $value => $label)
                                <button type="button" @click="!locked && (form.suitability = '{{ $value }}')"
                                        :class="form.suitability === '{{ $value }}' ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-slate-200 text-slate-500 hover:bg-slate-50'"
                                        class="rounded-xl border px-3 py-3 text-xs font-semibold transition">{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Hire --}}
                    <div>
                        <p class="text-sm font-semibold text-slate-900">If you were in the position to do so, would you hire him/her for employment?</p>
                        <div class="mt-2 grid gap-3 sm:grid-cols-3">
                            @foreach ($hire as $value => $label)
                                <button type="button" @click="!locked && (form.recommend = '{{ $value }}')"
                                        :class="form.recommend === '{{ $value }}' ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-slate-200 text-slate-500 hover:bg-slate-50'"
                                        class="rounded-xl border px-4 py-3 text-xs font-semibold transition">{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 p-6">
                    <p class="text-xs" :class="toast ? 'text-emerald-600' : 'text-slate-400'"
                       x-text="toast || (complete ? 'Ready to submit.' : 'Complete every row, then answer the two questions to submit.')"></p>

                    <div class="flex flex-wrap gap-3">
                        <button type="button" @click="exportPdf()" :disabled="busy"
                                class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-40">
                            Export PDF
                        </button>
                        <button type="button" @click="saveDraft()" :disabled="form.status === 'submitted'"
                                class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-40">
                            Save draft
                        </button>
                        <button type="button" @click="submit()" :disabled="!complete || form.status === 'submitted'"
                                class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-40">
                            Submit evaluation
                        </button>
                    </div>
                </footer>
            
                </div>
            </section>
        </div>

        {{-- PNPKI signing dialog --}}
        <div x-show="signOpen" x-cloak @keydown.escape.window="signOpen = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div @click.outside="signOpen = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg text-slate-900">Sign with PNPKI</h3>
                <p class="mt-1 text-xs text-slate-500">
                    Signing <strong x-text="intern.name"></strong>'s mid-term evaluation. Your certificate and password are used
                    once to sign the PDF and are not stored. A signed evaluation can no longer be changed.
                </p>

                <div class="mt-5 space-y-4">
                    <div>
                        <label class="text-xs font-semibold text-slate-700">PNPKI certificate (.p12 or .pfx)</label>
                        <input type="file" x-ref="cert" accept=".p12,.pfx"
                               class="mt-1 block w-full rounded-xl border border-slate-200 text-sm text-slate-600 file:mr-3 file:border-0 file:bg-slate-100 file:px-4 file:py-2.5 file:text-xs file:font-semibold">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-700">Certificate password</label>
                        <input type="password" x-ref="pass" autocomplete="off" @keydown.enter="doSign()"
                               class="mt-1 w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    </div>
                    <label class="flex items-start gap-2 text-xs text-slate-600">
                        <input type="checkbox" x-ref="confirm" class="mt-0.5 rounded border-slate-300">
                        <span>I confirm this is my evaluation and I authorize my digital signature on it.</span>
                    </label>
                    <p x-show="signError" x-text="signError" class="rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700"></p>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" @click="signOpen = false" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
                    <button type="button" @click="doSign()" :disabled="signBusy"
                            class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 hover:bg-blue-700 disabled:opacity-40"
                            x-text="signBusy ? 'Signing…' : 'Sign evaluation'"></button>
                </div>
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
            Alpine.data('internEvaluator', () => ({
                interns: @json($interns),
                defaultSections: @json($sections),
                period: 'Mid-term',
                current: 1,
                forms: {},
                toast: '',
                busy: false,
                signOpen: false,
                signBusy: false,
                signError: '',
                init() {
                    this.interns.forEach(i => {
                        this.forms[i.id] = {
                            status: i.status,
                            ratings: Object.assign({}, i.ratings),
                            outcomes: Object.assign({}, i.outcomes),
                            periods: Object.assign({}, i.periods),
                            comments: Object.assign({}, i.comments),
                            suitability: i.suitability,
                            recommend: i.recommend,
                            signed: i.signed,
                            signer: i.signer,
                            signedAt: i.signedAt,
                            signedUrl: i.signedUrl,
                        };
                    });
                    this.current = this.interns.length ? this.interns[0].id : null;
                },
                get form() { return this.forms[this.current] || { status: 'pending', ratings: {}, outcomes: {}, periods: {}, comments: {}, suitability: '', recommend: '' }; },
                get locked() { return this.form.status === 'submitted'; },
                // a submitted evaluation shows the form it was filled in with; the rest use the current form
                get sections() { return this.intern.sections || this.defaultSections; },
                get allItems() { return this.sections.flatMap(s => s.items); },
                get intern() { return this.interns.find(i => i.id === this.current) || { name: '', initials: '', program: '', hours: 0, requiredHours: 0, hoursLeft: 0, locked: false, tone: '' }; },
                sectionAvg(sec) {
                    const v = sec.items.map(i => this.form.ratings[i.key]).filter(Boolean);
                    return v.length ? (v.reduce((a, b) => a + b, 0) / v.length).toFixed(2) : '—';
                },
                get average() {
                    let sum = 0, w = 0;
                    this.sections.forEach(sec => {
                        const v = sec.items.map(i => this.form.ratings[i.key]).filter(Boolean);
                        if (v.length) { sum += (v.reduce((a, b) => a + b, 0) / v.length) * sec.weight; w += sec.weight; }
                    });
                    return w ? (sum / w).toFixed(1) : '—';
                },
                get complete() {
                    return this.allItems.every(i => {
                        const o = this.form.outcomes[i.key];
                        return o && (o === 'na' || this.form.ratings[i.key]);
                    }) && this.form.suitability !== '' && this.form.recommend !== '';
                },
                outcomeChanged(key) {
                    if (this.form.outcomes[key] === 'na') delete this.form.ratings[key];
                    if (this.form.status === 'pending') this.form.status = 'draft';
                },
                select(id) {
                    this.current = id;
                    this.toast = '';
                },
                rate(key, n) {
                    if (this.form.status === 'submitted') return;
                    this.form.ratings[key] = n;
                    if (this.form.status === 'pending') this.form.status = 'draft';
                },
                remaining() {
                    return Object.values(this.forms).filter(f => f.status !== 'submitted').length;
                },
                send(submit) {
                    const f = this.form;
                    return ojtPost(@js(url('supervisor/evaluations')) + '/' + this.current, {
                        ratings: Object.assign({}, f.ratings), outcomes: Object.assign({}, f.outcomes), periods: Object.assign({}, f.periods), comments: Object.assign({}, f.comments),
                        suitability: f.suitability || null, recommend: f.recommend || null, submit,
                    }).then(res => {
                        f.status = res.status;
                        this.toast = submit ? 'Evaluation submitted.' : 'Draft saved.';
                    }).catch(e => { this.toast = e.message; });
                },
                saveDraft() { this.send(false); },
                async exportPdf() {
                    this.busy = true;
                    try {
                        // Unsubmitted work is saved first so the PDF matches what is on screen
                        if (this.form.status !== 'submitted') {
                            const res = await ojtPost(@js(url('supervisor/evaluations')) + '/' + this.current, {
                                ratings: Object.assign({}, this.form.ratings), outcomes: Object.assign({}, this.form.outcomes), periods: Object.assign({}, this.form.periods), comments: Object.assign({}, this.form.comments),
                                suitability: this.form.suitability || null, recommend: this.form.recommend || null, submit: false,
                            });
                            this.form.status = res.status;
                        }
                        window.location.href = this.intern.pdfUrl;
                    } catch (e) { this.toast = e.message; }
                    this.busy = false;
                },
                openSign() { this.signError = ''; this.signOpen = true; },
                async doSign() {
                    const file = this.$refs.cert.files[0];
                    if (!file) { this.signError = 'Choose your PNPKI certificate file first.'; return; }
                    const body = new FormData();
                    body.append('certificate', file);
                    body.append('password', this.$refs.pass.value);
                    if (this.$refs.confirm.checked) body.append('confirm', '1');

                    this.signBusy = true; this.signError = '';
                    try {
                        const r = await fetch(@js(url('supervisor/evaluations')) + '/' + this.current + '/sign', {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) },
                            body,
                        });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors)[0][0] : 'Signing failed. Please try again.'));
                        Object.assign(this.form, { signed: true, signer: j.signer, signedAt: j.signedAt, signedUrl: j.signedUrl });
                        this.$refs.pass.value = ''; this.$refs.cert.value = ''; this.$refs.confirm.checked = false;
                        this.signOpen = false;
                        this.toast = 'Evaluation signed.';
                    } catch (e) { this.signError = e.message; }
                    this.signBusy = false;
                },
                submit() { this.send(true); },
                badgeLabel(id) {
                    const s = this.forms[id] ? this.forms[id].status : 'pending';
                    return { submitted: 'Submitted', draft: 'Draft', pending: 'Not started' }[s];
                },
                badgeClass(id) {
                    const s = this.forms[id] ? this.forms[id].status : 'pending';
                    return {
                        submitted: 'bg-emerald-50 text-emerald-700',
                        draft: 'bg-amber-50 text-amber-700',
                        pending: 'bg-slate-100 text-slate-500',
                    }[s];
                },
            }));
        });
    </script>
</x-layouts.app>
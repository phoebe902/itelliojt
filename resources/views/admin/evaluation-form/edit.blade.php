@php
    $field = 'w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20';
@endphp

<x-layouts.app title="Evaluation form">
    <div class="max-w-4xl" x-data="evaluationFormEditor(@js($sections), {{ $maxSections }}, {{ $maxItems }})">
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Coordinator</p>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Evaluation form</h1>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                @foreach ($errors->all() as $message) <p>{{ $message }}</p> @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('evaluation-form.update') }}" class="mt-8 space-y-6">
            @csrf @method('PUT')

            <template x-for="(sec, si) in sections" :key="sec.uid">
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <input type="hidden" :name="'sections[' + si + '][key]'" :value="sec.key">

                    <div class="grid gap-4 sm:grid-cols-[1fr_9rem_6rem_auto] sm:items-end">
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">Section name</span>
                            <input type="text" maxlength="60" x-model="sec.label" :name="'sections[' + si + '][label]'" class="mt-1 {{ $field }}" placeholder="e.g. Performance">
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">Column heading</span>
                            <input type="text" maxlength="40" x-model="sec.column" :name="'sections[' + si + '][column]'" class="mt-1 {{ $field }}" placeholder="Factors">
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">Weight (%)</span>
                            <input type="number" min="1" max="100" x-model.number="sec.weight" :name="'sections[' + si + '][weight]'" class="mt-1 {{ $field }}">
                        </label>
                        <button type="button" @click="removeSection(si)" x-show="sections.length > 1"
                                class="rounded-lg px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50">Remove section</button>
                    </div>

                    <p class="mt-5 text-xs font-semibold text-slate-500">Rows to rate</p>
                    <ul class="mt-2 space-y-2">
                        <template x-for="(it, ii) in sec.items" :key="it.uid">
                            <li class="flex items-center gap-2">
                                <input type="hidden" :name="'sections[' + si + '][items][' + ii + '][key]'" :value="it.key">
                                <input type="text" maxlength="200" x-model="it.label" :name="'sections[' + si + '][items][' + ii + '][label]'"
                                       class="{{ $field }}" placeholder="What the supervisor rates">
                                <button type="button" @click="move(sec, ii, -1)" :disabled="ii === 0" class="rounded-lg px-2 py-1.5 text-slate-400 hover:bg-slate-100 disabled:opacity-30" aria-label="Move up">↑</button>
                                <button type="button" @click="move(sec, ii, 1)" :disabled="ii === sec.items.length - 1" class="rounded-lg px-2 py-1.5 text-slate-400 hover:bg-slate-100 disabled:opacity-30" aria-label="Move down">↓</button>
                                <button type="button" @click="sec.items.splice(ii, 1)" :disabled="sec.items.length === 1" class="rounded-lg px-2 py-1.5 text-rose-500 hover:bg-rose-50 disabled:opacity-30" aria-label="Remove row">✕</button>
                            </li>
                        </template>
                    </ul>
                    <button type="button" @click="addItem(sec)" :disabled="sec.items.length >= maxItems"
                            class="mt-3 text-xs font-semibold text-blue-600 hover:text-blue-700 disabled:opacity-40">+ Add row</button>
                </section>
            </template>

            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center gap-4">
                    <button type="button" @click="addSection()" :disabled="sections.length >= maxSections"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 disabled:opacity-40">+ Add section</button>
                    <p class="text-sm">
                        Total weight:
                        <span class="font-semibold" :class="total === 100 ? 'text-emerald-600' : 'text-rose-600'" x-text="total + '%'"></span>
                        <span class="text-xs text-slate-400" x-show="total !== 100">(must be 100%)</span>
                    </p>
                </div>
                <button :disabled="total !== 100" class="rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">Save form</button>
            </div>
        </form>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-400">
            <p>{{ $inUse }} {{ \Illuminate\Support\Str::plural('evaluation', $inUse) }} submitted so far. Renaming a row keeps its ratings; deleting a row only affects evaluations made from now on.</p>

            @if ($customized)
                <form method="POST" action="{{ route('evaluation-form.reset') }}" onsubmit="return confirm('Go back to the standard ITIP-3 form? Submitted evaluations keep the form they were filled in with.')">
                    @csrf
                    <button class="font-semibold text-slate-500 underline hover:text-slate-800">Reset to the ITIP-3 form</button>
                </form>
            @endif
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('evaluationFormEditor', (initial, maxSections, maxItems) => ({
                maxSections, maxItems, n: 0, sections: [],
                init() {
                    this.sections = initial.map(s => this.section(s));
                },
                uid() { return ++this.n; },
                section(s) {
                    return {
                        uid: this.uid(), key: s.key || '', label: s.label || '', column: s.column || '', weight: Number(s.weight) || 0,
                        items: (s.items && s.items.length ? s.items : [{}]).map(i => ({ uid: this.uid(), key: i.key || '', label: i.label || '' })),
                    };
                },
                get total() { return this.sections.reduce((t, s) => t + (parseInt(s.weight) || 0), 0); },
                addSection() { if (this.sections.length < this.maxSections) this.sections.push(this.section({ column: 'Factors', weight: 0 })); },
                removeSection(i) { if (this.sections.length > 1) this.sections.splice(i, 1); },
                addItem(sec) { if (sec.items.length < this.maxItems) sec.items.push({ uid: this.uid(), key: '', label: '' }); },
                move(sec, i, d) { const j = i + d; if (j < 0 || j >= sec.items.length) return; [sec.items[i], sec.items[j]] = [sec.items[j], sec.items[i]]; },
            }));
        });
    </script>
</x-layouts.app>

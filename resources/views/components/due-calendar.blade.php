@props(['dues' => [], 'title' => 'Due dates', 'subtitle' => 'Deadlines and scheduled events'])

{{-- Month calendar of due dates. $dues: [{date: 'Y-m-d', title, detail, tone: rose|amber|blue|violet, kind}] --}}
<section x-data="dueCalendar(@js(array_values($dues)))" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 class="text-lg text-slate-900">{{ $title }}</h2>
            <p class="mt-1 text-xs text-slate-400">{{ $subtitle }}</p>
        </div>
        <div class="flex items-center gap-1">
            <button type="button" @click="shift(-1)" aria-label="Previous month" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 19l-7-7 7-7" /></svg>
            </button>
            <button type="button" @click="goToday()" class="rounded-lg px-2 py-1 text-[11px] font-semibold text-slate-500 hover:bg-slate-100">Today</button>
            <button type="button" @click="shift(1)" aria-label="Next month" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7" /></svg>
            </button>
        </div>
    </div>

    <p class="mt-4 text-sm font-semibold text-slate-800" x-text="monthLabel"></p>

    <div class="mt-2 grid grid-cols-7 text-center text-[10px] font-semibold uppercase tracking-wide text-slate-400">
        <template x-for="d in ['S','M','T','W','T','F','S']"><span class="py-1" x-text="d"></span></template>
    </div>

    <div class="grid grid-cols-7 gap-y-0.5 text-center">
        <template x-for="(cell, i) in cells" :key="i">
            <button type="button" :disabled="!cell" @click="cell && (selected = cell.key)"
                    class="relative mx-auto flex h-9 w-9 flex-col items-center justify-center rounded-lg text-xs transition"
                    :class="!cell ? 'invisible' : (selected === cell.key ? 'bg-blue-600 font-semibold text-white' : (cell.today ? 'bg-blue-50 font-semibold text-blue-700' : 'text-slate-600 hover:bg-slate-100'))">
                <span x-text="cell ? cell.day : ''"></span>
                <span class="absolute bottom-1 flex gap-0.5" x-show="cell && cell.tones.length">
                    <template x-for="t in (cell ? cell.tones : [])" :key="t">
                        <span class="h-1 w-1 rounded-full" :class="selected === cell.key ? 'bg-white' : dot[t]"></span>
                    </template>
                </span>
            </button>
        </template>
    </div>

    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-[10px] text-slate-400">
        <span class="flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>Overdue</span>
        <span class="flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>Within 3 days</span>
        <span class="flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>Upcoming</span>
        <span class="flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-violet-500"></span>Event</span>
    </div>

    <div class="mt-4 border-t border-slate-100 pt-4">
        <p class="text-xs font-semibold text-slate-700" x-text="selectedLabel"></p>
        <ul class="mt-2 space-y-2">
            <template x-for="(d, i) in selectedItems" :key="i">
                <li class="flex items-start gap-2.5 rounded-xl border border-slate-100 p-3">
                    <span class="mt-1 h-2 w-2 shrink-0 rounded-full" :class="dot[d.tone]"></span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-slate-800" x-text="d.title"></p>
                        <p class="mt-0.5 text-[11px] text-slate-400" x-show="d.detail" x-text="d.detail"></p>
                    </div>
                </li>
            </template>
        </ul>
        <p x-show="selectedItems.length === 0" class="mt-2 text-xs text-slate-400">Nothing due on this day.</p>
    </div>
</section>

@once
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('dueCalendar', (dues) => ({
                dues,
                dot: { rose: 'bg-rose-500', amber: 'bg-amber-400', blue: 'bg-blue-500', violet: 'bg-violet-500' },
                view: new Date(new Date().getFullYear(), new Date().getMonth(), 1),
                selected: '',
                key(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); },
                init() {
                    // Start on the next thing that is due (or today when nothing is)
                    const today = this.key(new Date());
                    const next = this.dues.find(d => d.date >= today);
                    this.selected = next ? next.date : today;
                    if (next) { const [y, m] = next.date.split('-'); this.view = new Date(+y, +m - 1, 1); }
                },
                get monthLabel() { return this.view.toLocaleString('en-US', { month: 'long', year: 'numeric' }); },
                get cells() {
                    const y = this.view.getFullYear(), m = this.view.getMonth();
                    const blanks = new Date(y, m, 1).getDay(), days = new Date(y, m + 1, 0).getDate();
                    const todayKey = this.key(new Date());
                    const out = Array(blanks).fill(null);
                    for (let d = 1; d <= days; d++) {
                        const k = this.key(new Date(y, m, d));
                        const tones = [...new Set(this.dues.filter(x => x.date === k).map(x => x.tone))].slice(0, 3);
                        out.push({ day: d, key: k, today: k === todayKey, tones });
                    }
                    return out;
                },
                get selectedItems() { return this.dues.filter(d => d.date === this.selected); },
                get selectedLabel() {
                    if (!this.selected) return '';
                    const [y, m, d] = this.selected.split('-');
                    return new Date(+y, +m - 1, +d).toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' });
                },
                shift(n) { this.view = new Date(this.view.getFullYear(), this.view.getMonth() + n, 1); },
                goToday() { const t = new Date(); this.view = new Date(t.getFullYear(), t.getMonth(), 1); this.selected = this.key(t); },
            }));
        });
    </script>
@endonce

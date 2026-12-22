@props(['name' => 'student_id', 'selected' => null, 'placeholder' => 'Type a name or student number', 'inputClass' => ''])
@php $endpoint = route('students.lookup'); @endphp

{{-- Search-as-you-type student field: submits the chosen student's id as $name --}}
<div x-data="{
        q: @js($selected ? $selected->last_name . ', ' . $selected->first_name . ' (' . $selected->student_number . ')' : ''),
        id: @js($selected?->id),
        list: [], open: false, busy: false, timer: null,
        lookup() {
            this.id = null;
            clearTimeout(this.timer);
            this.timer = setTimeout(async () => {
                this.busy = true;
                try {
                    const r = await fetch(@js($endpoint) + '?q=' + encodeURIComponent(this.q), { headers: { Accept: 'application/json' } });
                    this.list = r.ok ? await r.json() : [];
                } catch (e) { this.list = []; }
                this.busy = false; this.open = true;
            }, 200);
        },
        pick(s) { this.id = s.id; this.q = s.label + ' (' + s.note.split(' · ')[0] + ')'; this.open = false; },
     }" class="relative" @click.outside="open = false" @keydown.escape="open = false">
    <input type="hidden" name="{{ $name }}" :value="id">
    <input type="search" x-model="q" @input="lookup()" @focus="if (!list.length) lookup(); else open = true" autocomplete="off"
           placeholder="{{ $placeholder }}" :required="!id" class="{{ $inputClass }}">
    <ul x-cloak x-show="open" class="absolute z-30 mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 text-sm shadow-lg">
        <template x-for="s in list" :key="s.id">
            <li><button type="button" @click="pick(s)" class="block w-full px-4 py-2 text-left hover:bg-slate-50">
                <span class="font-medium text-slate-800" x-text="s.label"></span>
                <span class="block text-[11px] text-slate-400" x-text="s.note"></span>
            </button></li>
        </template>
        <li x-show="!list.length && !busy" class="px-4 py-3 text-xs text-slate-400">No students match.</li>
    </ul>
    <p class="mt-1 text-[11px] text-slate-400" x-show="q && !id" x-cloak>Pick a student from the list.</p>
</div>

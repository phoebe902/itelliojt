@php
    $editing = $student->exists;
    $field   = 'mt-1 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20';
@endphp

<x-layouts.app :title="$editing ? 'Edit student' : 'Add student'">
    <div class="max-w-2xl"
         x-data="{
             program: @js((string) old('program_id', $student->program_id ?? '')),
             college: @js((string) ($programMeta[old('program_id', $student->program_id)]['college'] ?? ($colleges->count() === 1 ? $colleges->first()->id : ''))),
             programs: @js($programs->map(fn ($p) => ['id' => (string) $p->id, 'college' => (string) $p->college_id, 'label' => $p->code . ' · ' . $p->name])->values()),
             programsFor() { return this.programs.filter(p => String(p.college) === String(this.college)); },
             hours: @js(old('required_hours', $student->required_hours)),
             meta: @js($programMeta),
         }">
        <a href="{{ $editing ? route('students.show', $student) : route('students.index') }}" class="text-xs font-semibold text-slate-400 hover:text-blue-700">&larr; {{ $editing ? $student->full_name : 'Students' }}</a>

        <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-blue-600">Intern directory</p>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">{{ $editing ? 'Edit student' : 'Add student' }}</h1>

        <form method="POST" action="{{ $editing ? route('students.update', $student) : route('students.store') }}"
              class="mt-8 space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            @if ($editing) @method('PUT') @endif

            <div class="grid grid-cols-2 gap-4">
                <label class="block">
                    <span class="text-xs font-semibold text-slate-600">First name</span>
                    <input name="first_name" value="{{ old('first_name', $student->first_name) }}" required class="{{ $field }}">
                    @error('first_name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="text-xs font-semibold text-slate-600">Last name</span>
                    <input name="last_name" value="{{ old('last_name', $student->last_name) }}" required class="{{ $field }}">
                    @error('last_name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </label>
            </div>

            <label class="block">
                <span class="text-xs font-semibold text-slate-600">Student number</span>
                <input name="student_number" value="{{ old('student_number', $student->student_number) }}" placeholder="e.g. BSIT-2025-0142" required class="{{ $field }}">
                @error('student_number') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="text-xs font-semibold text-slate-600">College</span>
                <select x-model="college" @change="program = ''; hours = ''" class="{{ $field }}">
                    <option value="">— Choose a college —</option>
                    @foreach ($colleges as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->code }})</option>
                    @endforeach
                </select>
            </label>

            <div class="grid grid-cols-2 gap-4">
                <label class="block">
                    <span class="text-xs font-semibold text-slate-600">Program</span>
                    <select name="program_id" x-model="program" :disabled="!college"
                            @change="if (meta[program]) hours = meta[program].hours"
                            class="{{ $field }} disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400">
                        <option value="" x-text="college ? '— Choose a program —' : 'Choose a college first'"></option>
                        <template x-for="p in programsFor()" :key="p.id">
                            <option :value="p.id" :selected="String(p.id) === String(program)" x-text="p.label"></option>
                        </template>
                    </select>
                    @error('program_id') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </label>

                <label class="block">
                    <span class="text-xs font-semibold text-slate-600">Required OJT hours</span>
                    <input type="number" name="required_hours" x-model="hours" min="1" max="2000" required class="{{ $field }}">
                    @error('required_hours') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </label>
            </div>
@if ($editing)
    <div class="text-sm">
        <span class="text-xs font-semibold text-slate-600">Faculty supervisor</span>
        <p class="mt-1 text-slate-700">{{ $student->faculty?->full_name ?? 'Not assigned' }}</p>
        <p class="mt-0.5 text-[11px] text-slate-400">Follows the intern's company. Change it under College &gt; Faculty supervisors.</p>
    </div>
@endif
            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ $editing ? route('students.show', $student) : route('students.index') }}" class="rounded-xl px-4 py-2.5 text-sm font-medium text-slate-500 hover:text-slate-800">Cancel</a>
                <button class="rounded-xl bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 hover:bg-blue-700">
                    {{ $editing ? 'Save changes' : 'Add student' }}
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
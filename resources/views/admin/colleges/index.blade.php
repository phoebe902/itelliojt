@php
    $field = 'mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20';
    $editId = old('edit_id');
@endphp

<x-layouts.app title="Colleges">
    <div x-data="{
            open: @js($errors->any()),
            mode: @js($editId ? 'edit' : 'create'),
            editId: @js($editId),
            action: @js($editId ? route('admin.colleges.update', $editId) : route('admin.colleges.store')),
            form: {
                code: @js(old('code', '')), name: @js(old('name', '')),
                required_hours: @js(old('required_hours', $defaultHours)),
                is_active: @js((bool) old('is_active', true)),
                staff: @js(array_map('intval', old('staff', []))),
            },
            create() {
                this.mode = 'create'; this.editId = null; this.action = @js(route('admin.colleges.store'));
                this.form = { code: '', name: '', required_hours: @js($defaultHours), is_active: true, staff: [] };
                this.open = true;
            },
            edit(c) {
                this.mode = 'edit'; this.editId = c.id; this.action = c.url;
                this.form = { code: c.code, name: c.name, required_hours: c.required_hours, is_active: c.is_active, staff: c.staff };
                this.open = true;
            },
         }">

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-medium tracking-tight text-slate-900">Colleges</h1>
            </div>
            <button type="button" @click="create()"
                    class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700">+ Add college</button>
        </div>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
        @endif
        @if ($unassigned > 0)
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                {{ $unassigned }} active coordinator{{ $unassigned > 1 ? 's are' : ' is' }} not assigned to a college and can still see every student. Assign them below.
            </div>
        @endif

        <section class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-6 py-4">College</th>
                            <th class="px-6 py-4">OJT hours</th>
                            <th class="px-6 py-4">Coordinators</th>
                            <th class="px-6 py-4">Programs</th>
                            <th class="px-6 py-4">Students</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($colleges as $college)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <p class="text-sm font-semibold text-slate-900">{{ $college->name }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $college->code }}@unless ($college->is_active) · inactive @endunless</p>
                                </td>
                                <td class="px-6 py-4 text-sm font-semibold text-slate-700">{{ $college->required_hours }} hrs</td>
                                <td class="px-6 py-4 text-sm text-slate-600">
                                    @forelse ($college->staff as $u)
                                        <span class="block">{{ $u->full_name }} <span class="text-[11px] text-slate-400">Coordinator</span></span>
                                    @empty
                                        <span class="text-slate-400">None assigned</span>
                                    @endforelse
                                </td>
                                <td class="px-6 py-4 text-sm font-semibold text-slate-700">{{ $college->programs_count }}</td>
                                <td class="px-6 py-4 text-sm font-semibold text-slate-700">{{ $college->students_total }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button"
                                                @click="edit(@js([
                                                    'id' => $college->id, 'url' => route('admin.colleges.update', $college),
                                                    'code' => $college->code, 'name' => $college->name,
                                                    'required_hours' => $college->required_hours, 'is_active' => $college->is_active,
                                                    'staff' => $college->staff->pluck('id')->all(),
                                                ]))"
                                                class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Edit</button>
                                        <form method="POST" action="{{ route('admin.colleges.destroy', $college) }}" onsubmit="return confirm('Delete {{ addslashes($college->code) }}?')">
                                            @csrf @method('DELETE')
                                            <button class="rounded-lg px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-16 text-center text-sm text-slate-400">No colleges yet. Add the first one.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div x-cloak x-show="open" x-transition.opacity @keydown.escape.window="open = false"
             class="fixed inset-0 z-40 flex items-center justify-center bg-slate-900/40 p-4">
            <div @click.outside="open = false" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-slate-900" x-text="mode === 'edit' ? 'Edit college' : 'Add college'"></h2>
                    <button type="button" @click="open = false" class="text-slate-400 hover:text-slate-600" aria-label="Close">✕</button>
                </div>

                <form method="POST" :action="action" class="mt-5 space-y-4">
                    @csrf
                    <template x-if="mode === 'edit'">
                        <div><input type="hidden" name="_method" value="PUT"><input type="hidden" name="edit_id" :value="editId"></div>
                    </template>

                    <div class="grid grid-cols-3 gap-4">
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">Code</span>
                            <input name="code" x-model="form.code" required placeholder="CICT" class="{{ $field }} uppercase">
                            @error('code') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="col-span-2 block">
                            <span class="text-xs font-semibold text-slate-500">College name</span>
                            <input name="name" x-model="form.name" required class="{{ $field }}">
                            @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                    </div>

                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Required OJT hours for this college</span>
                        <input type="number" name="required_hours" x-model="form.required_hours" min="1" max="2000" required class="{{ $field }}">
                        @error('required_hours') <span class="block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>

                    <fieldset>
                        <legend class="text-xs font-semibold text-slate-500">Coordinators of this college</legend>
                        <div class="mt-2 max-h-40 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-3">
                            @forelse ($staff as $u)
                                <label class="flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" name="staff[]" value="{{ $u->id }}" x-model.number="form.staff" class="h-4 w-4 rounded border-slate-300 text-blue-600">
                                    {{ $u->full_name }}
                                </label>
                            @empty
                                <p class="text-xs text-slate-400">No active coordinators yet. Approve their accounts under Users first.</p>
                            @endforelse
                        </div>
                    </fieldset>

                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="h-4 w-4 rounded border-slate-300 text-blue-600">
                        Active
                    </label>

                    <label class="flex items-start gap-2 text-sm text-slate-600" x-show="mode === 'edit'">
                        <input type="checkbox" name="apply_to_students" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600">
                        <span>Also update current students' required hours</span>
                    </label>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="open = false" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-800">Cancel</button>
                        <button class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700" x-text="mode === 'edit' ? 'Save changes' : 'Add college'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>

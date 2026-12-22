@php
    $chevron = 'M8.25 4.5l7.5 7.5-7.5 7.5';
    $tabUrl  = fn (?\App\Enums\RiskLevel $level) => route('students.index', [
        ...request()->except(['risk', 'page']),
        ...($level ? ['risk' => $level->value] : []),
    ]);
@endphp

<x-layouts.app title="Students">

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Intern directory</p>
            <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Students</h1>
        </div>
@if ($canManage)
        <div class="flex flex-wrap items-center gap-3" x-data="{ copied: false, importing: @js($errors->has('file')) }">
            <button type="button"
                    @click="navigator.clipboard.writeText(@js(route('register'))).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                    class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    x-text="copied ? 'Link copied' : 'Copy sign-up link'"></button>
            <a href="{{ route('students.export', request()->query()) }}"
               class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Export CSV
            </a>
            @if (auth()->user()->role === \App\Enums\UserRole::Administrator)
                <button type="button" @click="importing = true"
                        class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Import students
                </button>
            @endif
            <a href="{{ Route::has('students.create') ? route('students.create') : '#' }}"
               class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700">
                + Add student
            </a>

            @if (auth()->user()->role === \App\Enums\UserRole::Administrator)
                {{-- Import students (Excel or CSV) --}}
                <div x-cloak x-show="importing" x-transition.opacity @keydown.escape.window="importing = false"
                     class="fixed inset-0 z-40 flex items-center justify-center bg-slate-900/40 p-4">
                    <div @click.outside="importing = false" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                        <div class="flex items-center justify-between">
                            <h2 class="text-lg font-semibold text-slate-900">Import students</h2>
                            <button type="button" @click="importing = false" class="text-slate-400 hover:text-slate-600" aria-label="Close">✕</button>
                        </div>

                        @if ($errors->has('file'))
                            <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first('file') }}</div>
                        @endif

                        <form method="POST" action="{{ route('admin.students.import.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                            @csrf
                            <input type="file" name="file" accept=".xlsx,.csv,text/csv,text/plain,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required
                                   class="block w-full rounded-xl border border-slate-200 bg-white text-sm text-slate-600 file:mr-4 file:border-0 file:bg-blue-50 file:px-4 file:py-3 file:text-sm file:font-semibold file:text-blue-700">
                            <button class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700">Import</button>
                        </form>

                        <div class="mt-6 border-t border-slate-100 pt-5 text-sm text-slate-600">
                            <p class="font-semibold text-slate-900">File format</p>
                            <ul class="mt-2 list-disc space-y-1 pl-5">
                                <li>First row is a header. Required columns: <code>student_number</code>, <code>first_name</code>, <code>last_name</code>, <code>college</code> (like <code>CICT</code>) and <code>program</code> (like <code>BSIT</code>).</li>
                                <li>Optional: <code>required_hours</code> (blank uses the program's hours).</li>
                                <li>Excel (.xlsx) or CSV file, up to {{ number_format(\App\Support\StudentImport::MAX_ROWS) }} rows and 2 MB. Only the first sheet is read.</li>
                                <li>Students already on the list are skipped. Keep student numbers as text so leading zeros are kept.</li>
                            </ul>
                            <a href="{{ route('admin.students.import.template') }}" class="mt-3 inline-block font-semibold text-blue-600 hover:text-blue-700">Download the Excel template</a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
@endif
    </div>
@if (session('status'))
    <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
@endif
@if (session('import'))
    @php $r = session('import'); @endphp
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg text-slate-900">Import finished</h2>
        <div class="mt-4 grid grid-cols-3 gap-4 text-center">
            <div class="rounded-xl bg-emerald-50 p-4"><p class="text-2xl font-semibold text-emerald-700">{{ $r['created'] }}</p><p class="text-xs text-emerald-700">Added</p></div>
            <div class="rounded-xl bg-slate-50 p-4"><p class="text-2xl font-semibold text-slate-700">{{ $r['skipped'] }}</p><p class="text-xs text-slate-500">Already on the list</p></div>
            <div class="rounded-xl bg-rose-50 p-4"><p class="text-2xl font-semibold text-rose-700">{{ count($r['errors']) }}</p><p class="text-xs text-rose-700">Rows with problems</p></div>
        </div>
        @if ($r['errors'])
            <p class="mt-5 text-sm font-semibold text-slate-900">Rows that were not imported</p>
            <ul class="mt-2 max-h-64 list-disc space-y-1 overflow-y-auto pl-5 text-sm text-slate-600">
                @foreach ($r['errors'] as $msg) <li>{{ $msg }}</li> @endforeach
            </ul>
            <p class="mt-3 text-xs text-slate-400">Fix those rows and import the file again. Students already on the list are skipped, so nothing is duplicated.</p>
        @endif
    </section>
@endif
@if (session('error') || ($errors->any() && ! $errors->has('file')))
    <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') ?? $errors->first() }}</div>
@endif
    {{-- Summary strip --}}
    <div class="mt-8 grid grid-cols-2 divide-x divide-slate-200 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:grid-cols-4">
        <div class="flex items-start gap-3 p-6">
            <span class="mt-2 h-2.5 w-2.5 rounded-full bg-blue-600"></span>
            <div>
                <p class="text-2xl font-semibold text-slate-900">{{ $total }}</p>
                <p class="text-xs text-slate-400">Total interns</p>
            </div>
        </div>

        @foreach (\App\Enums\RiskLevel::cases() as $level)
            <div class="flex items-start gap-3 p-6">
                <span class="mt-2 h-2.5 w-2.5 rounded-full {{ $level->dot() }}"></span>
                <div>
                    <p class="text-2xl font-semibold text-slate-900">{{ $counts[$level->value] ?? 0 }}</p>
                    <p class="text-xs text-slate-400">{{ $level->label() }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Table card --}}
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm"
             x-data="{ selected: [], pageIds: @js($students->pluck('id')->map(fn ($i) => (string) $i)->all()),
                       get all() { return this.pageIds.length > 0 && this.selected.length === this.pageIds.length; },
                       toggleAll() { this.selected = this.all ? [] : [...this.pageIds]; } }">

        {{-- Toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 p-5">
            <nav class="flex flex-wrap gap-1">
                @php $tabs = [[null, 'All students'], ...array_map(fn ($l) => [$l, $l->label()], \App\Enums\RiskLevel::cases())]; @endphp
                @foreach ($tabs as [$level, $label])
                    <a href="{{ $tabUrl($level) }}"
                       @class([
                           'rounded-lg px-4 py-2 text-xs font-semibold transition',
                           'bg-blue-50 text-blue-700' => $risk === $level,
                           'text-slate-500 hover:bg-slate-50 hover:text-slate-800' => $risk !== $level,
                       ])>{{ $label }}</a>
                @endforeach
            </nav>

            {{-- Account status is separate from risk, so it is a filter chip rather than another risk tab --}}
            @if ($noAccount > 0 || request('account') === 'no')
                <a href="{{ route('students.index', [...request()->except(['account', 'page']), ...(request('account') === 'no' ? [] : ['account' => 'no'])]) }}"
                   title="Students on the list who have not registered yet"
                   @class(['inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold transition',
                           'border-amber-300 bg-amber-50 text-amber-800' => request('account') === 'no',
                           'border-slate-200 text-slate-500 hover:border-amber-300 hover:text-amber-700' => request('account') !== 'no'])>
                    <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                    No account yet
                    <span class="rounded-full bg-white/80 px-1.5 text-[11px] text-slate-600">{{ $noAccount }}</span>
                    @if (request('account') === 'no') <span aria-hidden="true">&times;</span> @endif
                </a>
            @endif

            <div class="flex flex-wrap items-center gap-2">
            {{-- Quick search: name, student number or company --}}
            <form method="GET" action="{{ route('students.index') }}" class="flex gap-2">
                @foreach (['risk' => $risk?->value, 'sort' => request('sort'), 'dir' => request('dir'), 'per_page' => request('per_page'), 'college' => request('college'), 'program' => request('program'), 'faculty' => request('faculty'), 'company' => request('company'), 'account' => request('account')] as $k => $v)
                    @if ($v) <input type="hidden" name="{{ $k }}" value="{{ $v }}"> @endif
                @endforeach
                <input type="search" name="search" value="{{ $search }}" placeholder="Search name, ID or company"
                       class="w-60 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
            </form>

            {{-- Filter & sort (Alpine.js) --}}
            <div x-data="{ open: false }" class="relative">
                <button type="button" @click="open = !open"
                        class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">
                    Filter &amp; sort
                </button>

                <div x-cloak x-show="open" x-transition.opacity
                     @click.outside="open = false" @keydown.escape.window="open = false"
                     class="absolute right-0 z-20 mt-2 w-80 rounded-xl border border-slate-200 bg-white p-4 shadow-lg">
                    <form method="GET" action="{{ route('students.index') }}" class="space-y-3">
                        @if ($risk)
                            <input type="hidden" name="risk" value="{{ $risk->value }}">
                        @endif
                        <input type="hidden" name="search" value="{{ $search }}">
                        @php $sel = 'mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm'; @endphp

                        @if ($filters['colleges']->count() > 1)
                            <label class="block"><span class="text-xs font-semibold text-slate-500">College</span>
                                <select name="college" class="{{ $sel }}">
                                    <option value="">All colleges</option>
                                    @foreach ($filters['colleges'] as $c) <option value="{{ $c->id }}" @selected(request('college') == $c->id)>{{ $c->code }}</option> @endforeach
                                </select></label>
                        @endif
                        <label class="block"><span class="text-xs font-semibold text-slate-500">Program</span>
                            <select name="program" class="{{ $sel }}">
                                <option value="">All programs</option>
                                @foreach ($filters['programs'] as $p) <option value="{{ $p->id }}" @selected(request('program') == $p->id)>{{ $p->full_code }}</option> @endforeach
                            </select></label>
                        <label class="block"><span class="text-xs font-semibold text-slate-500">Faculty supervisor</span>
                            <select name="faculty" class="{{ $sel }}">
                                <option value="">Anyone</option>
                                <option value="none" @selected(request('faculty') === 'none')>No supervisor</option>
                                @foreach ($filters['faculty'] as $f) <option value="{{ $f->id }}" @selected(request('faculty') == $f->id)>{{ $f->first_name }} {{ $f->last_name }}</option> @endforeach
                            </select></label>
                        <label class="block"><span class="text-xs font-semibold text-slate-500">Company</span>
                            <select name="company" class="{{ $sel }}">
                                <option value="">Any</option>
                                <option value="none" @selected(request('company') === 'none')>Unplaced</option>
                                @foreach ($filters['companies'] as $c) <option value="{{ $c->id }}" @selected(request('company') == $c->id)>{{ $c->name }}</option> @endforeach
                            </select></label>
                        <label class="block"><span class="text-xs font-semibold text-slate-500">Account</span>
                            <select name="account" class="{{ $sel }}">
                                <option value="">Any</option>
                                <option value="yes" @selected(request('account') === 'yes')>Has an account</option>
                                <option value="no"  @selected(request('account') === 'no')>No account yet</option>
                            </select></label>

                        <div class="grid grid-cols-3 gap-2">
                            <label class="col-span-1 block"><span class="text-xs font-semibold text-slate-500">Sort</span>
                                <select name="sort" class="{{ $sel }}">
                                    @foreach ($sorts as $key => $label) <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option> @endforeach
                                </select></label>
                            <label class="block"><span class="text-xs font-semibold text-slate-500">Order</span>
                                <select name="dir" class="{{ $sel }}">
                                    <option value="asc" @selected($dir === 'asc')>Asc</option>
                                    <option value="desc" @selected($dir === 'desc')>Desc</option>
                                </select></label>
                            <label class="block"><span class="text-xs font-semibold text-slate-500">Rows</span>
                                <select name="per_page" class="{{ $sel }}">
                                    @foreach ($perPages as $n) <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option> @endforeach
                                </select></label>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <a href="{{ route('students.index') }}" class="text-sm text-slate-500 hover:text-slate-800">Reset</a>
                            <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Apply</button>
                        </div>
                    </form>             </form>
                </div>
            </div>
            </div>
        </div>

        @if ($canManage)
        {{-- Bulk actions (appear once rows are ticked) --}}
        <div x-cloak x-show="selected.length" class="flex flex-wrap items-center gap-3 border-y border-blue-100 bg-blue-50/60 px-5 py-3 text-sm">
            <span class="font-semibold text-blue-800"><span x-text="selected.length"></span> selected</span>

            <form method="POST" action="{{ route('students.bulk') }}" class="flex items-center gap-2">
                @csrf <input type="hidden" name="action" value="faculty">
                <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
                <select name="faculty_id" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                    <option value="">No supervisor</option>
                    @foreach ($filters['faculty'] as $f) <option value="{{ $f->id }}">{{ $f->first_name }} {{ $f->last_name }}</option> @endforeach
                </select>
                <button class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">Set supervisor</button>
            </form>

            <form method="POST" action="{{ route('students.bulk') }}" class="flex items-center gap-2">
                @csrf <input type="hidden" name="action" value="program">
                <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
                <select name="program_id" required class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                    <option value="">Move to program…</option>
                    @foreach ($filters['programs'] as $p) <option value="{{ $p->id }}">{{ $p->code }}</option> @endforeach
                </select>
                <button class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">Move</button>
            </form>

            <form method="POST" action="{{ route('students.bulk') }}" class="ml-auto" onsubmit="return confirm('Remove the selected students? This also removes their records.')">
                @csrf <input type="hidden" name="action" value="delete">
                <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
                <button class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">Delete</button>
            </form>
        </div>
        @endif

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[60rem] text-left">
                <thead class="border-y border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    <tr>
                        @if ($canManage)
                            <th class="w-10 py-3.5 pl-5"><input type="checkbox" :checked="all" @change="toggleAll()" aria-label="Select all on this page" class="h-4 w-4 rounded border-slate-300 text-blue-600"></th>
                        @endif
                        <th class="px-4 py-3.5">Student</th>
                        <th class="px-4 py-3.5">Program</th>
                        <th class="px-4 py-3.5">Placement</th>
                        <th class="px-4 py-3.5">OJT progress</th>
                        <th class="px-4 py-3.5">Hours</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5"></th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($students as $student)
                        <tr class="transition hover:bg-slate-50/70">
                            @if ($canManage)
                                <td class="w-10 py-3.5 pl-5"><input type="checkbox" value="{{ $student->id }}" x-model="selected" aria-label="Select {{ $student->full_name }}" class="h-4 w-4 rounded border-slate-300 text-blue-600"></td>
                            @endif
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    @php $noAcct = ! $hasAccount->has(mb_strtolower($student->student_number)); @endphp
                                    <span class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-xs font-semibold {{ $student->risk_level->avatar() }}">
                                        {{ $student->initials }}
                                        @if ($noAcct)<span class="absolute -right-1 -top-1 h-3 w-3 rounded-full border-2 border-white bg-amber-400" title="No account yet"></span>@endif
                                    </span>
                                    <div>
                                        <p class="whitespace-nowrap text-sm font-semibold text-slate-900">{{ $student->full_name }}</p>
                                        <p class="whitespace-nowrap text-xs text-slate-500">{{ $student->student_number }}</p>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 py-3.5">
                                @if ($student->program)
                                    <p class="whitespace-nowrap text-sm font-semibold text-slate-800">{{ $student->program->college?->code ?? $student->program->code }}</p>
                                    <p class="max-w-[14rem] truncate text-xs text-slate-500" title="{{ $student->program->name }}">{{ $student->program->name }}</p>
                                @else
                                    <span class="text-sm text-slate-400">&mdash;</span>
                                @endif
                            </td>

                            <td class="max-w-[12rem] px-4 py-3.5 text-sm text-slate-600">
                                <span class="block truncate" title="{{ $student->company?->name }}">{{ $student->company?->name ?? 'Unplaced' }}</span>
                            </td>

                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="h-2 w-28 overflow-hidden rounded-full bg-slate-200">
                                        <div class="h-full rounded-full bg-blue-600" style="width: {{ $student->progress }}%"></div>
                                    </div>
                                    <span class="w-9 text-xs font-medium text-slate-600">{{ $student->progress }}%</span>
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-4 py-3.5 text-sm font-semibold text-slate-700">
                                {{ $student->rendered_hours }} / {{ $student->required_hours }}
                            </td>

                            <td class="px-4 py-3.5">
                                <span class="inline-block whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold {{ $student->risk_level->badge() }}">
                                    {{ $student->risk_level->label() }}
                                </span>
                            </td>

                            <td class="px-4 py-3.5 text-right">
                                <a href="{{ Route::has('students.show') ? route('students.show', $student) : '#' }}"
                                   class="text-slate-400 hover:text-slate-700" aria-label="View {{ $student->full_name }}">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="{{ $chevron }}" />
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 8 : 7 }}" class="px-6 py-16 text-center text-sm text-slate-400">
                                No students match your filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($students->hasPages())
            <div class="border-t border-slate-100 px-6 py-4">
                {{ $students->links() }}
            </div>
        @endif
    </section>
</x-layouts.app>
@php
    $icons = [
        'building' => 'M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21',
        'clock'    => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'document' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
        'chart'    => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
        'chevron'  => 'M8.25 4.5l7.5 7.5-7.5 7.5',
    ];

    $statCards = [
        ['icon' => 'building', 'tone' => 'bg-blue-50 text-blue-600',       'value' => $counts['active'] ?? 0, 'label' => 'Active placements',   'note' => ''],
        ['icon' => 'document', 'tone' => 'bg-rose-50 text-rose-600',       'value' => $stats['unplaced'],     'label' => 'Unassigned students', 'note' => 'Need a host company'],
        ['icon' => 'clock',    'tone' => 'bg-amber-50 text-amber-600',     'value' => $stats['open'],         'label' => 'Open slots',          'note' => 'Across active companies'],
        ['icon' => 'chart',    'tone' => 'bg-emerald-50 text-emerald-600', 'value' => $stats['students'] ? round($stats['placed'] / $stats['students'] * 100) . '%' : '0%', 'label' => 'Placement rate', 'note' => $stats['placed'] . ' of ' . $stats['students'] . ' students'],
    ];

    $statusStyles = [
        'active'    => 'bg-emerald-50 text-emerald-700',
        'completed' => 'bg-blue-50 text-blue-700',
        'cancelled' => 'bg-slate-100 text-slate-500',
    ];

    $tabs = ['active' => 'Active', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
    $field = 'mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20';

    $unplaced = $students->whereNull('company_id');
    $placedStudents = $students->whereNotNull('company_id');
@endphp

<x-layouts.app title="Placements">
    <div x-data="{ open: @js($errors->place->any()), attn: null }">

        {{-- Header --}}
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-medium tracking-tight text-slate-900">Student placements</h1>
            </div>

            @if (! in_array(auth()->user()->role, [\App\Enums\UserRole::FacultySupervisor, \App\Enums\UserRole::Administrator], true))
                <button type="button" @click="open = true"
                        class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700">
                    + New placement
                </button>
            @endif
        </div>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error') || $errors->default->any())
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') ?? $errors->default->first() }}</div>
        @endif

        {{-- Stat cards --}}
        <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($statCards as $card)
                <div class="flex items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div>
                        <p class="text-xs text-slate-500">{{ $card['label'] }}</p>
                        <p class="mt-2 text-2xl font-medium text-slate-900">{{ $card['value'] }}</p>
                    </div>
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $card['tone'] }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="{{ $icons[$card['icon']] }}" />
                        </svg>
                    </span>
                </div>
            @endforeach
        </div>

        {{-- Table --}}
        <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" x-data="{ q: '' }">
            <header class="flex flex-wrap items-center justify-between gap-3 p-6">
                <div>
                    <h2 class="text-lg text-slate-900">Current placements</h2>
                </div>
            <nav class="flex gap-1">
                @foreach ($tabs as $value => $label)
                    <a href="{{ route('placements.index', ['status' => $value]) }}"
                       @class([
                           'rounded-lg px-4 py-2 text-xs font-semibold transition',
                           'bg-blue-50 text-blue-700' => $status === $value,
                           'text-slate-500 hover:bg-slate-50 hover:text-slate-800' => $status !== $value,
                       ])>{{ $label }} <span class="ml-1 text-slate-400">{{ $counts[$value] ?? 0 }}</span></a>
                @endforeach
            </nav>
            </header>
            <div class="border-t border-slate-100 p-4">
<div class="relative w-full sm:max-w-xs">
    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
    <input type="search" x-model="q" placeholder="Search student, company or supervisor" aria-label="Search"
           class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-700 placeholder-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
</div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[600px] text-left">
                    <thead class="border-y border-slate-100 bg-slate-50/70">
                        <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            <th class="px-6 py-3.5">Student</th>
                            <th class="px-6 py-3.5">Host company</th>
                                                        <th class="px-6 py-3.5">Period</th>
                                                                                    <th class="px-6 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse ($placements as $placement)
                            <tr class="transition hover:bg-slate-50/70" x-show="!q.trim() || $el.textContent.toLowerCase().includes(q.trim().toLowerCase())">
                                <td class="px-6 py-4">
                                    <a href="{{ auth()->user()->role === \App\Enums\UserRole::FacultySupervisor ? route('faculty.students.show', $placement->student) : route('students.show', $placement->student) }}" class="flex items-center gap-4">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-xs font-semibold text-blue-600">{{ $placement->student->initials }}</span>
                                        <span>
                                            <span class="block text-sm font-semibold text-slate-900">{{ $placement->student->full_name }}</span>
                                            <span class="block text-[11px] text-slate-400">{{ $placement->student->program?->code }}</span><span hidden>{{ $placement->student->student_number }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-600" title="Supervisor: {{ $placement->company->supervisor_name ?? '—' }}">{{ $placement->company->name }}<span hidden>{{ $placement->company->supervisor_name }}</span></td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">{{ $placement->start_date->format('M j') }} – {{ $placement->end_date?->format('M j, Y') ?? 'open' }}</td>
                                <td class="px-6 py-4">
                                    @if ($placement->status === 'active' && ! in_array(auth()->user()->role, [\App\Enums\UserRole::FacultySupervisor, \App\Enums\UserRole::Administrator], true))
                                        <div class="flex items-center justify-end gap-2">
                                            @php $issues = $attention[$placement->id] ?? []; @endphp
                                            @if ($issues === [])
                                                <form method="POST" action="{{ route('placements.update', $placement) }}"
                                                      onsubmit="return confirm('Mark this placement as completed? The company slot will open up.')">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="status" value="completed">
                                                    <button class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Complete</button>
                                                </form>
                                            @else
                                                <button type="button"
                                                        @click="attn = @js(['name' => $placement->student->full_name, 'action' => route('placements.update', $placement), 'issues' => $issues])"
                                                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Complete</button>
                                            @endif
                                            <form method="POST" action="{{ route('placements.update', $placement) }}"
                                                  onsubmit="return confirm('Cancel this placement?')">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="cancelled">
                                                <button class="rounded-lg px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">Cancel</button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-16 text-center text-sm text-slate-400">No {{ $status }} placements.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($placements->hasPages())
                <div class="border-t border-slate-100 px-6 py-4">{{ $placements->links() }}</div>
            @endif
        </section>

        {{-- Attention modal: student is not yet eligible to be tagged as completed --}}
        <div x-cloak x-show="attn" x-transition.opacity @keydown.escape.window="attn = null"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4" role="dialog" aria-modal="true">
            <div @click.outside="attn = null" class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>
                    </span>
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Attention needed</h2>
                        <p class="mt-1 text-sm text-slate-500"><span class="font-medium text-slate-700" x-text="attn?.name"></span> is not yet eligible to be tagged as completed.</p>
                    </div>
                </div>

                <ul class="mt-5 space-y-2">
                    <template x-for="i in (attn?.issues || [])" :key="i.label">
                        <li class="rounded-xl border border-amber-200 bg-amber-50/60 px-4 py-3">
                            <p class="text-sm font-semibold text-amber-900" x-text="i.label"></p>
                            <p class="mt-0.5 text-xs text-amber-800" x-text="i.detail"></p>
                        </li>
                    </template>
                </ul>

                <p class="mt-4 text-xs text-slate-500">You can still proceed. These notes will be ignored and the placement will be completed anyway; the override is recorded in the audit log.</p>

                <form method="POST" :action="attn?.action" class="mt-5 flex justify-end gap-3">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="completed">
                    <input type="hidden" name="acknowledged" value="1">
                    <button type="button" @click="attn = null" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-800">Go back</button>
                    <button class="rounded-lg bg-amber-600 px-5 py-2 text-sm font-semibold text-white hover:bg-amber-700">Proceed anyway</button>
                </form>
            </div>
        </div>

        {{-- Place student modal --}}
        <div x-cloak x-show="open" x-transition.opacity @keydown.escape.window="open = false"
             class="fixed inset-0 z-40 flex items-center justify-center bg-slate-900/40 p-4">
            <div @click.outside="open = false" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-slate-900">Place student</h2>
                    <button type="button" @click="open = false" class="text-slate-400 hover:text-slate-600" aria-label="Close">✕</button>
                </div>

                <form method="POST" action="{{ route('placements.store') }}" class="mt-5 space-y-4">
                    @csrf

                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Student</span>
                        <select name="student_id" required class="{{ $field }}">
                            <option value="">Select a student</option>
                            <optgroup label="Unplaced ({{ $unplaced->count() }})">
                                @foreach ($unplaced as $s)
                                    <option value="{{ $s->id }}" @selected((string) old('student_id') === (string) $s->id)>{{ $s->last_name }}, {{ $s->first_name }} ({{ $s->student_number }})</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Already placed (moves them)">
                                @foreach ($placedStudents as $s)
                                    <option value="{{ $s->id }}" @selected((string) old('student_id') === (string) $s->id)>{{ $s->last_name }}, {{ $s->first_name }} · now at {{ $s->company?->name }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                        @error('student_id', 'place') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Company</span>
                        <select name="company_id" required class="{{ $field }}">
                            <option value="">Select a company</option>
                            @foreach ($companies as $company)
                                @php $openSlots = max(0, $company->capacity - $company->students_count); @endphp
                                <option value="{{ $company->id }}" @disabled($openSlots === 0) @selected((string) old('company_id') === (string) $company->id)>
                                    {{ $company->name }} — {{ $openSlots }} open {{ \Illuminate\Support\Str::plural('slot', $openSlots) }}
                                </option>
                            @endforeach
                        </select>
                        @error('company_id', 'place') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>

                    <div class="grid grid-cols-2 gap-4">
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">Start date</span>
                            <input type="date" name="start_date" value="{{ old('start_date', today()->toDateString()) }}" required class="{{ $field }}">
                            @error('start_date', 'place') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">End date</span>
                            <input type="date" name="end_date" value="{{ old('end_date') }}" class="{{ $field }}">
                            @error('end_date', 'place') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                    </div>

                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Notes</span>
                        <input name="notes" value="{{ old('notes') }}" class="{{ $field }}">
                    </label>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="open = false" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-800">Cancel</button>
                        <button class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Place student</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
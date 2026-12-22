<x-layouts.app title="My students">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Faculty Supervisor</p>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">My students</h1>
    </div>

    @if (session('status'))
        <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="mt-8 grid grid-cols-2 divide-x divide-slate-200 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:grid-cols-4">
        @foreach ([
            ['Assigned students',    $stats['assigned'], 'bg-blue-600'],
            ['High risk',            $stats['high'],     'bg-rose-500'],
            ['Overdue reports',      $stats['overdue'],  'bg-amber-400'],
            ['Open flags',           $stats['flags'],    'bg-violet-500'],
        ] as [$label, $value, $dot])
            <div class="flex items-start gap-3 p-6">
                <span class="mt-2 h-2.5 w-2.5 rounded-full {{ $dot }}"></span>
                <div>
                    <p class="text-2xl font-semibold text-slate-900">{{ $value }}</p>
                    <p class="text-xs text-slate-400">{{ $label }}</p>
                </div>
            </div>
        @endforeach
    </div>

    @if (! empty($filtered))
        <div class="mt-6 flex items-center justify-between gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
            <span>Showing {{ $students->count() }} of {{ $stats['assigned'] }} assigned students.</span>
            <a href="{{ route('faculty.students.index') }}" class="font-semibold hover:underline">Show everyone</a>
        </div>
    @endif

    <section class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm" x-data="{ q: '' }">
        <div class="border-b border-slate-100 p-4">
<div class="relative w-full sm:max-w-xs">
    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
    <input type="search" x-model="q" placeholder="Search by name, student no. or company" aria-label="Search"
           class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-700 placeholder-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
</div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-6 py-4">Student</th>
                        <th class="px-6 py-4">Company</th>
                        <th class="px-6 py-4">Progress</th>
                        <th class="px-6 py-4">Attendance (14 days)</th>
                        <th class="px-6 py-4">Last log</th>
                        <th class="px-6 py-4">Overdue</th>
                        <th class="px-6 py-4">Risk</th>
                        <th class="px-6 py-4"></th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($students as $s)
                        @php
                            $rate = $s->attendance_rate;
                            $bar  = $rate >= 80 ? 'bg-emerald-500' : ($rate >= 50 ? 'bg-amber-400' : 'bg-rose-500');
                            $last = $s->last_log ? \Illuminate\Support\Carbon::parse($s->last_log) : null;
                        @endphp
                        <tr class="transition hover:bg-slate-50/70" x-show="!q.trim() || $el.textContent.toLowerCase().includes(q.trim().toLowerCase())">
                            <td class="px-6 py-4">
                                <a href="{{ route('faculty.students.show', $s) }}" class="flex items-center gap-4">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-xs font-semibold {{ $s->risk_level->avatar() }}">{{ $s->initials }}</span>
                                    <span>
                                        <span class="block text-sm font-semibold text-slate-900">{{ $s->full_name }}</span>
                                        <span class="block text-[11px] text-slate-400">{{ $s->student_number }}</span>
                                    </span>
                                </a>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-600">{{ $s->company?->name ?? 'Unplaced' }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="h-1.5 w-24 overflow-hidden rounded-full bg-slate-200">
                                        <div class="h-full rounded-full bg-blue-600" style="width: {{ $s->progress }}%"></div>
                                    </div>
                                    <span class="text-xs text-slate-500">{{ $s->progress }}%</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="h-1.5 w-20 overflow-hidden rounded-full bg-slate-200">
                                        <div class="h-full rounded-full {{ $bar }}" style="width: {{ $rate }}%"></div>
                                    </div>
                                    <span class="text-xs text-slate-500">{{ $rate }}%</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-600">{{ $last ? $last->diffForHumans() : 'Never' }}</td>
                            <td class="px-6 py-4 text-sm">
                                @if ($s->overdue)
                                    <span class="rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700">{{ $s->overdue }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-block rounded-full px-3 py-1 text-[11px] font-semibold {{ $s->risk_level->badge() }}">{{ $s->risk_level->label() }}</span>
                                @if ($s->open_flags) <span class="ml-1 text-[11px] font-semibold text-rose-600">⚑ {{ $s->open_flags }}</span> @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('faculty.students.show', $s) }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Review</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-6 py-16 text-center text-sm text-slate-400">No students are assigned to you yet. The OJT Coordinator assigns them.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
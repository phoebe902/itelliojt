@php
    $field = 'mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20';
    $standings = \App\Models\MonitoringReport::STANDINGS;
    $modes = \App\Models\MonitoringReport::MODES;
@endphp

<x-layouts.app title="Monitoring">
    <div x-data="{ open: @js($errors->hasBag('report')) }">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Monitoring</p>
                <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Monitoring</h1>
                <x-monitoring-switch active="reports" />
            </div>

            @if ($canWrite)
                <button type="button" @click="open = true"
                        class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700">
                    + New report
                </button>
            @endif
        </div>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <form method="GET" class="mt-8 flex flex-wrap items-end gap-3">
            <div>
                <label class="text-[11px] font-semibold text-slate-500">Student</label>
                <select name="student" class="{{ $field }} block w-56" onchange="this.form.submit()">
                    <option value="">All students</option>
                    @foreach ($students as $s)
                        <option value="{{ $s->id }}" @selected((string) $studentId === (string) $s->id)>{{ $s->first_name }} {{ $s->last_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-[11px] font-semibold text-slate-500">Standing</label>
                <select name="standing" class="{{ $field }} block" onchange="this.form.submit()">
                    <option value="">Any</option>
                    @foreach ($standings as $k => [$label])
                        <option value="{{ $k }}" @selected($standing === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <div class="mt-6 space-y-4">
            @forelse ($reports as $r)
                <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $r->student->full_name }}</p>
                            <p class="mt-0.5 text-xs text-slate-400">
                                {{ $r->visit_date->format('M j, Y') }} · {{ $modes[$r->mode] ?? $r->mode }} · by {{ $r->author->full_name }}
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $standings[$r->standing][1] ?? 'bg-slate-100 text-slate-600' }}">{{ $standings[$r->standing][0] ?? $r->standing }}</span>
                            @if ($r->author_id === auth()->id() || auth()->user()->role === \App\Enums\UserRole::Administrator)
                                <form method="POST" action="{{ route('monitoring-reports.destroy', $r) }}" onsubmit="return confirm('Delete this report?')">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-slate-400 hover:text-rose-600">Delete</button>
                                </form>
                            @endif
                        </div>
                    </div>
                    <div class="mt-4 grid gap-4 md:grid-cols-2">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Findings</p>
                            <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $r->findings }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Recommendations</p>
                            <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $r->recommendations ?: '—' }}</p>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center text-sm text-slate-400">
                    No monitoring reports yet.
                </div>
            @endforelse
        </div>

        @if ($reports->hasPages())
            <div class="mt-6">{{ $reports->links() }}</div>
        @endif

        @if ($canWrite)
            <div x-cloak x-show="open" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4" @keydown.escape.window="open = false">
                <form method="POST" action="{{ route('monitoring-reports.store') }}" @click.outside="open = false"
                      class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                    @csrf
                    <h2 class="text-xl text-slate-900">New monitoring report</h2>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <label class="block sm:col-span-2">
                            <span class="text-xs font-semibold text-slate-700">Student</span>
                            <select name="student_id" required class="{{ $field }}">
                                <option value="">Choose a student</option>
                                @foreach ($students as $s)
                                    <option value="{{ $s->id }}" @selected(old('student_id') == $s->id)>{{ $s->first_name }} {{ $s->last_name }} ({{ $s->student_number }})</option>
                                @endforeach
                            </select>
                            @error('student_id', 'report') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-700">Date</span>
                            <input type="date" name="visit_date" required max="{{ today()->toDateString() }}" value="{{ old('visit_date', today()->toDateString()) }}" class="{{ $field }}">
                            @error('visit_date', 'report') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-700">Type</span>
                            <select name="mode" class="{{ $field }}">
                                @foreach ($modes as $k => $label)
                                    <option value="{{ $k }}" @selected(old('mode') === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block sm:col-span-2">
                            <span class="text-xs font-semibold text-slate-700">Overall standing</span>
                            <select name="standing" class="{{ $field }}">
                                @foreach ($standings as $k => [$label])
                                    <option value="{{ $k }}" @selected(old('standing') === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block sm:col-span-2">
                            <span class="text-xs font-semibold text-slate-700">Findings</span>
                            <textarea name="findings" rows="4" required maxlength="3000" class="{{ $field }}" placeholder="Work observed, attendance, attitude, concerns raised">{{ old('findings') }}</textarea>
                            @error('findings', 'report') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block sm:col-span-2">
                            <span class="text-xs font-semibold text-slate-700">Recommendations <span class="font-normal text-slate-400">(optional)</span></span>
                            <textarea name="recommendations" rows="3" maxlength="3000" class="{{ $field }}">{{ old('recommendations') }}</textarea>
                        </label>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancel</button>
                        <button class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Submit report</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-layouts.app>

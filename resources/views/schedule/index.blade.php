@php
    $hourPx    = 60;   // keep equal to HOUR_PX in the controller
    $colsStyle = "grid-template-columns: 4rem repeat({$dayCount}, minmax(0, 1fr));";
    $minWidth  = 64 + $dayCount * 130;
    $input     = 'mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 disabled:bg-slate-50 disabled:text-slate-500';
    $editId    = old('edit_id');
    $createUrl = route('schedule.store');
@endphp

<x-layouts.app title="Schedule">
    {{-- One Alpine scope so the calendar, the lists and the dialog share state --}}
    <div x-data="{
            open: @js($errors->any()),
            mode: @js($editId ? 'edit' : 'create'),
            readonly: false,
            confirmDelete: false,
            action: @js($editId ? route('schedule.update', $editId) : $createUrl),
            deleteUrl: @js($editId ? route('schedule.destroy', $editId) : null),
            editId: @js($editId),
            studentName: '',
            sharedBy: '', sharedTo: '',
            form: {
                title: @js(old('title', '')),
                type: @js(old('type', 'meeting')),
                date: @js(old('date', today()->toDateString())),
                start_time: @js(old('start_time', '09:00')),
                end_time: @js(old('end_time', '')),
                location: @js(old('location', '')),
                student_id: @js((string) old('student_id', '')),
                repeat_weeks: @js((string) old('repeat_weeks', '0')),
                share: @js((bool) old('share', false)),
                program_id: @js((string) old('program_id', '')),
            },
            filter: @js(collect($types)->map->value->values()),
            toggle(t) { this.filter = this.filter.includes(t) ? this.filter.filter(x => x !== t) : [...this.filter, t]; },
            create(date = null) {
                this.mode = 'create'; this.readonly = false; this.confirmDelete = false; this.editId = null; this.studentName = ''; this.sharedBy = ''; this.sharedTo = '';
                this.action = @js($createUrl); this.deleteUrl = null;
                this.form = { title: '', type: 'meeting', date: date ?? @js(today()->toDateString()), start_time: '09:00', end_time: '', location: '', student_id: '', repeat_weeks: '0', share: false, program_id: '' };
                this.open = true;
            },
            edit(e) {
                this.mode = 'edit'; this.readonly = ! e.can; this.confirmDelete = false; this.editId = e.id; this.studentName = e.student ?? ''; this.sharedBy = e.sharedBy ?? ''; this.sharedTo = e.sharedTo ?? '';
                this.action = e.updateUrl; this.deleteUrl = e.deleteUrl;
                this.form = { title: e.title, type: e.type, date: e.date, start_time: e.start_time, end_time: e.end_time, location: e.location, student_id: e.student_id, repeat_weeks: '0', share: e.shared, program_id: e.program_id };
                this.open = true;
            },
         }">

        {{-- Header --}}
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Coordination calendar</p>
                <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Schedule</h1>
            </div>

            <button type="button" @click="create()"
                    class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700">
                + New event
            </button>
        </div>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('warning'))
            <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ session('warning') }}</div>
        @endif

        <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-[2.3fr_1fr]">

            {{-- Week calendar --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                {{-- Toolbar --}}
                <div class="flex flex-wrap items-center justify-between gap-3 p-5">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('schedule.index', ['week' => $prevWeek]) }}" aria-label="Previous week"
                           class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50">‹</a>
                        <span class="text-sm font-medium text-slate-800">{{ $label }}</span>
                        <a href="{{ route('schedule.index', ['week' => $nextWeek]) }}" aria-label="Next week"
                           class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50">›</a>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        {{-- Type filter --}}
                        @foreach ($types as $type)
                            <button type="button" @click="toggle('{{ $type->value }}')"
                                    :class="filter.includes('{{ $type->value }}') ? 'border-slate-300 bg-white text-slate-700' : 'border-slate-100 bg-slate-50 text-slate-300 line-through'"
                                    class="flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-medium transition">
                                <span class="h-2 w-2 rounded-full {{ $type->bar() }}"></span>{{ $type->label() }}
                            </button>
                        @endforeach

                        <a href="{{ route('schedule.index') }}"
                           class="rounded-xl border border-slate-200 px-5 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Today
                        </a>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <div style="min-width: {{ $minWidth }}px">

                        {{-- Day headers --}}
                        <div class="grid border-y border-slate-200" style="{{ $colsStyle }}">
                            <div></div>
                            @foreach ($days as $day)
                                <div class="group flex items-center justify-center gap-2 border-l border-slate-100 py-4">
                                    <span class="text-[11px] uppercase text-slate-400">{{ $day['date']->format('D') }}</span>
                                    <span @class([
                                        'flex h-8 w-8 items-center justify-center rounded-full text-sm font-semibold',
                                        'bg-blue-600 text-white' => $day['isToday'],
                                        'text-slate-500'         => ! $day['isToday'],
                                    ])>{{ $day['date']->format('j') }}</span>
                                    <button type="button" @click="create('{{ $day['date']->toDateString() }}')"
                                            class="flex h-6 w-6 items-center justify-center rounded-full text-sm text-slate-300 opacity-0 transition hover:bg-blue-50 hover:text-blue-600 focus:opacity-100 group-hover:opacity-100"
                                            aria-label="Add an event on {{ $day['date']->format('l, F j') }}" title="Add an event on this day">+</button>
                                </div>
                            @endforeach
                        </div>

                        {{-- Time grid --}}
                        <div class="grid" style="{{ $colsStyle }} height: {{ $gridHeight * $hourPx / 60 }}px">

                            {{-- Hour labels --}}
                            <div class="relative">
                                @foreach ($hours as $i => $hour)
                                    <span class="absolute right-3 text-[10px] text-slate-400" style="top: {{ $i * $hourPx + 10 }}px">
                                        {{ \Illuminate\Support\Carbon::createFromTime($hour)->format('g A') }}
                                    </span>
                                @endforeach
                            </div>

                            {{-- Day columns --}}
                            @foreach ($days as $day)
                                <div class="relative border-l border-slate-100"
                                     style="background-image: linear-gradient(to bottom, #f1f5f9 1px, transparent 1px); background-size: 100% {{ $hourPx }}px;">

                                    @foreach ($day['items'] as $item)
                                        @php $event = $item['event']; @endphp
                                        <button type="button" @click="edit(@js($item['edit']))" x-show="filter.includes('{{ $event->type->value }}')"
                                                class="absolute overflow-hidden rounded-lg border-l-[3px] px-2.5 py-1.5 text-left transition hover:brightness-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 {{ $event->type->block() }} {{ $event->hasEnded() ? 'opacity-60' : '' }}"
                                                style="top: {{ $item['top'] }}px; height: {{ $item['height'] - 2 }}px; left: calc({{ $item['left'] }}% + 4px); width: calc({{ $item['width'] }}% - 8px);"
                                                title="{{ $event->title }} — {{ $event->subtitle }}">
                                            <p class="truncate text-[11px] font-semibold">{{ $event->title }}</p>
                                            <p class="truncate text-[10px] opacity-70">
                                                {{ $event->starts_at->format('g:i A') }}@if ($event->location) · {{ $event->location }}@endif
                                            </p>
                                            @if ($event->shared && $item['height'] >= 45)
                                                <p class="truncate text-[10px] font-semibold opacity-80">👥 Shared</p>
                                            @endif
                                            @if ($event->student && $item['height'] >= 60)
                                                <p class="truncate text-[10px] opacity-70">{{ $event->student->full_name }}</p>
                                            @endif
                                        </button>
                                    @endforeach

                                    @if ($day['isToday'] && $nowTop !== null)
                                        <div class="pointer-events-none absolute inset-x-0 z-10 flex items-center" style="top: {{ $nowTop * $hourPx / 60 }}px">
                                            <span class="-ml-1 h-2 w-2 rounded-full bg-rose-500"></span>
                                            <span class="h-px flex-1 bg-rose-500"></span>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            {{-- Right column --}}
            <div class="space-y-6">

                {{-- Today --}}
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg text-slate-900">Today</h2>
                        <span class="rounded-full bg-blue-50 px-3 py-1 text-[11px] font-semibold text-blue-700">
                            {{ $todayEvents->count() }} {{ \Illuminate\Support\Str::plural('event', $todayEvents->count()) }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-slate-400">{{ today()->format('l, F j') }}</p>

                    <ul class="mt-6 divide-y divide-slate-100">
                        @forelse ($todayEvents as $item)
                            @php $event = $item['model']; @endphp
                            <li>
                                <button type="button" @click="edit(@js($item['edit']))" class="flex w-full gap-4 py-4 text-left first:pt-0 {{ $event->hasEnded() ? 'opacity-60' : '' }}">
                                    <span class="w-0.5 shrink-0 rounded-full {{ $event->type->bar() }}"></span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] text-slate-400">{{ $event->starts_at->format('g:i A') }}</p>
                                        <p class="text-sm font-semibold text-slate-900">{{ $event->title }}</p>
                                        @if ($event->subtitle)
                                            <p class="truncate text-[11px] text-slate-400">{{ $event->subtitle }}</p>
                                        @endif
                                    </div>
                                </button>
                            </li>
                        @empty
                            <li class="py-8 text-center text-sm text-slate-400">Nothing scheduled today.</li>
                        @endforelse
                    </ul>
                </section>

                {{-- Coming up --}}
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg text-slate-900">Coming up</h2>
                    <p class="mt-1 text-xs text-slate-400">Next 14 days</p>

                    <ul class="mt-4 divide-y divide-slate-100">
                        @forelse ($upcoming as $item)
                            @php $event = $item['model']; @endphp
                            <li>
                                <button type="button" @click="edit(@js($item['edit']))" class="flex w-full gap-4 py-3 text-left first:pt-0">
                                    <span class="w-0.5 shrink-0 rounded-full {{ $event->type->bar() }}"></span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] text-slate-400">{{ $event->starts_at->format('D, M j') }} · {{ $event->starts_at->format('g:i A') }}</p>
                                        <p class="text-sm font-semibold text-slate-900">{{ $event->title }}</p>
                                        @if ($event->subtitle)
                                            <p class="truncate text-[11px] text-slate-400">{{ $event->subtitle }}</p>
                                        @endif
                                    </div>
                                </button>
                            </li>
                        @empty
                            <li class="py-6 text-center text-sm text-slate-400">Nothing coming up.</li>
                        @endforelse
                    </ul>
                </section>

                {{-- Important deadline --}}
                <section class="flex items-start gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-500">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-[10px] uppercase tracking-wide text-slate-400">Important deadline</p>

                        @if ($deadline)
                            <p class="mt-1 text-base font-medium text-slate-900">{{ $deadline['title'] }}</p>
                            <p class="mt-1 text-[11px] text-slate-400">
                                {{ $deadline['remaining'] }} {{ \Illuminate\Support\Str::plural('submission', $deadline['remaining']) }} remaining
                            </p>
                            <span class="mt-4 inline-block rounded-full bg-rose-50 px-3 py-1 text-[11px] font-semibold text-rose-600">
                                {{ $deadline['label'] }}
                            </span>
                        @else
                            <p class="mt-1 text-sm text-slate-500">No upcoming deadlines.</p>
                        @endif
                    </div>
                </section>
            </div>
        </div>

        {{-- Event dialog: new, edit, or view-only --}}
        <div x-cloak x-show="open" x-transition.opacity @keydown.escape.window="open = false"
             class="fixed inset-0 z-40 flex items-center justify-center bg-slate-900/40 p-4">
            <div @click.outside="open = false" class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-slate-900"
                        x-text="mode === 'create' ? 'New event' : (readonly ? 'Event details' : 'Edit event')">New event</h2>
                    <button type="button" @click="open = false" class="text-slate-400 hover:text-slate-600" aria-label="Close">✕</button>
                </div>

                <p x-cloak x-show="sharedBy" class="mt-3 rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-700">
                    Shared with you by <span class="font-semibold" x-text="sharedBy"></span>.
                </p>
                <p x-cloak x-show="! sharedBy && sharedTo" class="mt-3 rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-700">
                    Shared with <span x-text="sharedTo"></span>. It shows on their calendars.
                </p>

                <p x-cloak x-show="readonly" class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">
                    You can view this event but not change it. Only the person who added it, or a coordinator, can.
                </p>

                <form method="POST" :action="action" class="mt-5 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" value="PUT" :disabled="mode !== 'edit'">
                    <input type="hidden" name="edit_id" :value="editId" :disabled="mode !== 'edit'">

                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Title</span>
                        <input name="title" x-model="form.title" required :disabled="readonly" class="{{ $input }}">
                        @error('title') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>

                    <div class="grid grid-cols-2 gap-4">
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">Type</span>
                            <select name="type" x-model="form.type" :disabled="readonly" class="{{ $input }}">
                                @foreach ($types as $type)
                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                @endforeach
                            </select>
                            @error('type') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">Date</span>
                            <input type="date" name="date" x-model="form.date" required :disabled="readonly" class="{{ $input }}">
                            @error('date') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">Start time</span>
                            <input type="time" name="start_time" x-model="form.start_time" required :disabled="readonly" class="{{ $input }}">
                            @error('start_time') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">End time (optional)</span>
                            <input type="time" name="end_time" x-model="form.end_time" :disabled="readonly" class="{{ $input }}">
                            @error('end_time') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                    </div>

                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Location (optional)</span>
                        <input name="location" x-model="form.location" placeholder="Room 204, Online, On-site…" :disabled="readonly" class="{{ $input }}">
                        @error('location') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="block" x-show="! readonly">
                        <span class="text-xs font-semibold text-slate-500">Student (optional)</span>
                        <select name="student_id" x-model="form.student_id" class="{{ $input }}">
                            <option value="">— None —</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}">{{ $student->last_name }}, {{ $student->first_name }}</option>
                            @endforeach
                        </select>
                        @error('student_id') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>
                    <p x-cloak x-show="readonly" class="text-sm text-slate-600">
                        <span class="text-xs font-semibold text-slate-500">Student:</span> <span x-text="studentName || 'None'"></span>
                    </p>

                    {{-- Sharing (coordinators): the event also appears on faculty supervisors' calendars --}}
                    @if ($canShare)
                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3" x-show="! readonly">
                            <label class="flex items-start gap-3">
                                <input type="checkbox" name="share" value="1" x-model="form.share" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600">
                                <span>
                                    <span class="block text-sm font-semibold text-slate-700">Share with faculty supervisors</span>
                                    <span class="block text-[11px] text-slate-400">The event appears on their calendars too, e.g. a meeting or pre-departure orientation.</span>
                                </span>
                            </label>
                            <label class="mt-3 block" x-show="form.share" x-cloak>
                                <span class="text-xs font-semibold text-slate-500">Share with</span>
                                <select name="program_id" x-model="form.program_id" :disabled="! form.share" class="{{ $input }}">
                                    <option value="">All faculty supervisors in my college ({{ $shareTo['all'] }})</option>
                                    @foreach ($shareTo['programs'] as $p)
                                        <option value="{{ $p['id'] }}">{{ $p['label'] }} ({{ $p['faculty'] }})</option>
                                    @endforeach
                                </select>
                                @error('program_id') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                            </label>
                        </div>
                    @endif

                    {{-- Repeat (new events only) --}}
                    <label class="block" x-show="mode === 'create'">
                        <span class="text-xs font-semibold text-slate-500">Repeat weekly</span>
                        <select name="repeat_weeks" x-model="form.repeat_weeks" :disabled="mode !== 'create'" class="{{ $input }}">
                            <option value="0">Does not repeat</option>
                            @foreach ([1, 2, 3, 4, 6, 8, 12] as $n)
                                <option value="{{ $n }}">For {{ $n }} more {{ \Illuminate\Support\Str::plural('week', $n) }}</option>
                            @endforeach
                        </select>
                        <span class="mt-1 block text-[11px] text-slate-400">Each week becomes its own event, so you can change or delete one without touching the rest.</span>
                        @error('repeat_weeks') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>

                    <div class="flex items-center justify-between gap-3 pt-2">
                        <div>
                            <button type="button" x-cloak x-show="mode === 'edit' && ! readonly && deleteUrl && ! confirmDelete" @click="confirmDelete = true"
                                    class="rounded-lg px-3 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50">Delete</button>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button" @click="open = false"
                                    class="rounded-lg px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-800"
                                    x-text="readonly ? 'Close' : 'Cancel'">Cancel</button>
                            <button x-show="! readonly" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700"
                                    x-text="mode === 'create' ? 'Save event' : 'Save changes'">Save event</button>
                        </div>
                    </div>
                </form>

                {{-- Delete confirmation (its own form, outside the one above) --}}
                <form x-cloak x-show="confirmDelete" method="POST" :action="deleteUrl"
                      class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3">
                    @csrf
                    @method('DELETE')
                    <p class="text-sm text-rose-800">Delete this event? This cannot be undone.</p>
                    <div class="flex gap-2">
                        <button type="button" @click="confirmDelete = false" class="rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 hover:text-slate-900">Keep it</button>
                        <button class="rounded-lg bg-rose-600 px-4 py-1.5 text-sm font-semibold text-white hover:bg-rose-700">Yes, delete</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>

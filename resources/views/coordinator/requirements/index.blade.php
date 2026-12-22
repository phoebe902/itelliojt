@php
    $icons = [
        'check'    => 'M4.5 12.75l6 6 9-13.5',
        'clock'    => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'document' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
        'download' => 'M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3',
        'chevron'  => 'M8.25 4.5l7.5 7.5-7.5 7.5',
        'close'    => 'M6 18L18 6M6 6l12 12',
        'search'   => 'M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z',
    ];

    $phases = \App\Models\Requirement::PHASES;
    $phaseSubtitle = ['before' => 'Pre-deployment compliance', 'during' => 'Ongoing submissions', 'after' => 'Post-deployment completion'];
    $field = 'mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20';

    $tones = [
        'green' => ['num' => 'bg-emerald-50 text-emerald-700', 'bar' => 'bg-emerald-500'],
        'amber' => ['num' => 'bg-amber-50 text-amber-700',     'bar' => 'bg-amber-500'],
        'red'   => ['num' => 'bg-rose-50 text-rose-700',       'bar' => 'bg-rose-500'],
    ];
    $toneFor = fn (int $pct) => $pct >= 90 ? 'green' : ($pct >= 70 ? 'amber' : 'red');

    $summaryCards = [
        ['icon' => 'check',    'tone' => 'bg-emerald-50 text-emerald-600', 'value' => $compliance . '%', 'label' => 'One-time compliance', 'note' => $rows->count() . ' requirements tracked'],
        ['icon' => 'clock',    'tone' => 'bg-amber-50 text-amber-600',     'value' => $awaiting,         'label' => 'Pending review',       'note' => 'Documents need validation'],
        ['icon' => 'document', 'tone' => 'bg-rose-50 text-rose-600',       'value' => $overdue,          'label' => 'Overdue reports',      'note' => 'DTR / weekly reports not submitted'],
    ];

    $typeChip=[
        'document' => ['Document', 'bg-slate-100 text-slate-600'],
        'participation' => ['Participation', 'bg-violet-50 text-slate-700'], 
        'received' => ['From HTE', 'bg-amber-50 text-amber-700'],
        
        ];


        $ruleText =fn($req) => match($req->recurrence){
            'monthly' => 'Due: first Wednesday of the following month',
            'weekly' => 'Due: every Wednesday of the following week',
            default => $req->effective_due_on ? 'Due ' . $req->effective_due_on->format('M j, Y') . ($req->due_on ? '' : ' (phase deadline)') : 'No deadline set',

        };

        $storeUrl = route('requirements.store');
        $editId = old('edit_id');

    $phaseLabels = $phases;
    $phaseCopy = [
        'before' => ['empty' => 'Everyone has completed the pre-deployment requirements.'],
        'during' => ['empty' => 'Nobody has outstanding one-time requirements during duty.'],
        'after'  => ['empty' => 'Nobody has outstanding post-deployment requirements.'],
    ];
@endphp

<x-layouts.app title="Requirements">
    <div x-data="{
            reqOpen: @js($errors->requirement->any()),
            recOpen: @js($errors->record->any()),
            mode: @js($editId ? 'edit' : 'create'),
            editId: @js($editId),
            action: @js($editId ? route('requirements.update', $editId) : $storeUrl),
            form: {
                name: @js(old('name', '')),
                description: @js(old('description', '')),
                phase: @js(old('phase', 'before')),
                type: @js(old('type', 'document')),
                recurrence: @js(old('recurrence', 'none')),
                due_on: @js(old('due_on', '')),
                is_required: @js((bool) old('is_required', true)),
                programs: @js(array_map('intval', (array) old('programs', []))),
                program_due: @js((object) (array) old('program_due', [])),
            },
            recId: @js(old('requirement_id', '')),
            recurrenceMap: @js($recurrenceMap),
            createReq() {
                this.mode = 'create'; this.editId = null; this.action = @js($storeUrl);
                this.form = { name: '', description: '', phase: 'before', type: 'document', recurrence: 'none', due_on: '', is_required: true, programs: [], program_due: {} };
                this.reqOpen = true;
            },
            editReq(r) {
                this.mode = 'edit'; this.editId = r.id; this.action = r.url;
                this.form = { name: r.name, description: r.description ?? '', phase: r.phase, type: r.type, recurrence: r.recurrence, due_on: r.due_on ?? '', is_required: r.is_required, programs: r.programs ?? [], program_due: r.program_due ?? {} };
                this.reqOpen = true;
            },
         }">

        {{-- Header --}}
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Compliance center</p>
                <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">OJT requirements</h1>
            </div>

            @if ($canDefine)
                <div class="flex items-center gap-3">
                    @if ($canManage)
                    <button type="button" @click="recOpen = true"
                            class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-600 shadow-sm hover:bg-slate-50">
                        Record submission
                    </button>
                    @endif
                    <button type="button" @click="createReq()"
                            class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700">
                        + Add requirement
                    </button>
                </div>
            @endif
        </div>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->default->any())
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->default->first() }}</div>
        @endif

        {{-- Summary cards --}}
        <div class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-3">
            @foreach ($summaryCards as $card)
                <div class="flex items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div>
                        <p class="text-xs text-slate-500">{{ $card['label'] }}</p>
                        <p class="mt-2 text-2xl font-medium text-slate-900">{{ $card['value'] }}</p>
                        <p class="mt-1 text-[11px] text-slate-400">{{ $card['note'] }}</p>
                    </div>
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $card['tone'] }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="{{ $icons[$card['icon']] }}" />
                        </svg>
                    </span>
                </div>
            @endforeach
        </div>

        {{-- Phase tabs + needs attention --}}
        <div x-data="requirementsPage" @keydown.escape.window="panel = false" class="mt-6">

            <div class="inline-flex gap-1 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-sm">
                @foreach ($phases as $key => $label)
                    <button type="button"
                            @click="tab = '{{ $key }}'"
                            :class="tab === '{{ $key }}' ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'text-slate-500 hover:bg-slate-50'"
                            class="rounded-xl px-5 py-2.5 text-sm font-semibold transition">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-[1fr_360px]">

                {{-- Requirement lists --}}
                <div>
                    @foreach ($phases as $phaseKey => $phaseLabel)
                        @php $group = $rows->filter(fn ($r) => $r['requirement']->phase === $phaseKey)->values(); @endphp
                        <section x-show="tab === '{{ $phaseKey }}'" @if (! $loop->first) x-cloak @endif
                                 class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <header class="flex items-center justify-between gap-4 border-b border-slate-100 p-6">
                                <div>
                                    <h2 class="text-lg text-slate-900">{{ $phaseLabel }}</h2>
                                    <p class="mt-1 text-xs text-slate-400">{{ $phaseSubtitle[$phaseKey] }} &middot; {{ $group->count() }} {{ \Illuminate\Support\Str::plural('requirement', $group->count()) }}</p>
                                </div>
                                <div class="flex flex-wrap items-center justify-end gap-6">
                                @if ($canDefine)
                                    <form method="POST" action="{{ route('requirements.phase-deadline') }}" class="text-right">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="phase" value="{{ $phaseKey }}">
                                        <label class="block text-[10px] font-semibold uppercase tracking-wide text-slate-400">Deadline for this phase</label>
                                        <div class="mt-1 flex items-center gap-2">
                                            <input type="date" name="due_on" value="{{ $phaseDeadlines[$phaseKey]?->toDateString() }}"
                                                   class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs focus:border-blue-500 focus:outline-none">
                                            <button class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">Save</button>
                                        </div>
                                    </form>
                                @elseif ($phaseDeadlines[$phaseKey])
                                    <p class="text-xs text-slate-500">Phase deadline: <strong>{{ $phaseDeadlines[$phaseKey]->format('M j, Y') }}</strong></p>
                                @endif
                                <div class="w-36 text-right">
                                    <p class="text-sm font-semibold text-slate-900">{{ $phaseStats[$phaseKey] }}% complete</p>
                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full bg-blue-600" style="width: {{ $phaseStats[$phaseKey] }}%"></div>
                                    </div>
                                </div>
                                </div>
                            </header>

                            <ul class="divide-y divide-slate-100">
                                @forelse ($group as $row)
                                    @php
                                        $req  = $row['requirement'];
                                        $pct  = $row['expected'] > 0 ? min(100, (int) round($row['approved'] / $row['expected'] * 100)) : 0;
                                        $tone = $toneFor($pct);
                                    @endphp
                                    <li class="flex flex-wrap items-center gap-4 px-6 py-5 transition hover:bg-slate-50/70">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-semibold {{ $tones[$tone]['num'] }}">{{ $loop->iteration }}</span>

                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="text-sm font-semibold text-slate-900">{{ $req->name }}</p>
                                                <span class="rounded-md px-2 py-0.5 text-[10px] font-semibold {{ $typeChip[$req->type][1] }}">{{ $typeChip[$req->type][0] }}</span>
                                                @if ($req->recurrence !== 'none')
                                                    <span class="rounded-md bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-700">{{ \App\Models\Requirement::RECURRENCES[$req->recurrence] }}</span>
                                                @endif
                                                @if ($req->programs->isNotEmpty())
                                                    <span class="rounded-md bg-violet-50 px-2 py-0.5 text-[10px] font-semibold text-violet-700" title="Only students of these programs">{{ $req->programs->pluck('code')->implode(', ') }} only</span>
                                                @endif
                                                @unless ($req->is_required)
                                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500">Optional</span>
                                                @endunless
                                            </div>
                                            @if ($req->description)
                                                <p class="mt-1 text-xs leading-relaxed text-slate-400">{{ $req->description }}</p>
                                            @endif
                                            <p class="mt-1 text-[11px] text-slate-400">{{ $ruleText($req) }}</p>

                                            <div class="mt-2 flex flex-wrap gap-2">
                                                @if ($row['awaiting'])
                                                    <span class="rounded-full bg-blue-50 px-2.5 py-1 text-[10px] font-semibold text-blue-700">{{ $row['awaiting'] }} awaiting review</span>
                                                @endif
                                                @if ($row['missing'])
                                                    <span @class([
                                                        'rounded-full px-2.5 py-1 text-[10px] font-semibold',
                                                        'bg-rose-50 text-rose-700' => $req->recurrence !== 'none',
                                                        'bg-slate-100 text-slate-500' => $req->recurrence === 'none',
                                                    ])>{{ $row['missing'] }} {{ $req->recurrence !== 'none' ? 'overdue' : 'not submitted' }}</span>
                                                @endif
                                                @if ($row['rejected'])
                                                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-semibold text-amber-700">{{ $row['rejected'] }} rejected</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="w-40 shrink-0 sm:mr-2">
                                            <div class="mb-2 flex justify-between text-[11px] text-slate-400">
                                                <span>Approved</span>
                                                <span class="font-semibold text-slate-900">{{ $row['approved'] }}/{{ $row['expected'] }}</span>
                                            </div>
                                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                                                <div class="h-full rounded-full {{ $tones[$tone]['bar'] }}" style="width: {{ $pct }}%"></div>
                                            </div>
                                        </div>

                                        @if ($canDefine)
                                            <div class="flex shrink-0 items-center gap-2">
                                                <button type="button"
                                                        @click="editReq(@js([
                                                            'id' => $req->id,
                                                            'url' => route('requirements.update', $req),
                                                            'name' => $req->name,
                                                            'description' => $req->description,
                                                            'phase' => $req->phase,
                                                            'type' => $req->type,
                                                            'recurrence' => $req->recurrence,
                                                            'due_on' => $req->due_on?->toDateString(),
                                                            'is_required' => $req->is_required,
                                                            'programs' => $req->programs->pluck('id')->all(),
                                                            'program_due' => $req->programs->filter(fn ($p) => $p->pivot->due_on)->mapWithKeys(fn ($p) => [$p->id => \Illuminate\Support\Carbon::parse($p->pivot->due_on)->toDateString()])->all() ?: new \stdClass,
                                                        ]))"
                                                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Edit</button>

                                                <form method="POST" action="{{ route('requirements.destroy', $req) }}"
                                                      onsubmit="return confirm('Delete this requirement and all of its submissions?')">
                                                    @csrf @method('DELETE')
                                                    <button class="rounded-lg px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">Delete</button>
                                                </form>
                                            </div>
                                        @endif
                                    </li>
                                @empty
                                    <li class="px-6 py-10 text-center text-sm text-slate-400">No requirements in this phase.</li>
                                @endforelse
                            </ul>
                        </section>
                    @endforeach
                </div>

                <div class="space-y-6 self-start">

                    {{-- Needs attention (follows the selected phase tab) --}}
                    <aside class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h2 class="text-lg text-slate-900">Needs attention</h2>
                        <p class="mt-1 text-xs text-slate-400">
                            Students with outstanding requirements &middot; <span class="font-medium text-slate-500" x-text="phaseLabels[tab]"></span>
                        </p>

                        <div class="relative mt-4">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['search'] }}" /></svg>
                            <input type="search" x-model.debounce.150ms="search" placeholder="Search name, program, company or document"
                                   aria-label="Search students needing attention"
                                   class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-9 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <button type="button" x-show="search" x-cloak @click="search = ''" aria-label="Clear search"
                                    class="absolute right-2.5 top-1/2 flex h-6 w-6 -translate-y-1/2 items-center justify-center rounded-md text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['close'] }}" /></svg>
                            </button>
                        </div>

                        <p x-show="search.trim()" x-cloak class="mt-2 text-[11px] text-slate-400">
                            <span x-text="visible().length"></span> of <span x-text="listedCount()"></span> students
                        </p>

                        <ul class="mt-3 max-h-96 divide-y divide-slate-50 overflow-y-auto">
                            <template x-for="s in visible()" :key="s.id + '-' + tab">
                                <li>
                                    <button type="button" @click="open(s.id)"
                                            class="flex w-full items-center gap-3 rounded-lg py-3 text-left transition hover:bg-slate-50/70">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-xs font-bold" :class="s.tone" x-text="s.initials"></span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-semibold text-slate-900" x-text="s.name"></p>
                                            <p class="text-[11px] text-slate-400" x-text="summary(cur(s))"></p>
                                        </div>
                                        <svg class="h-4 w-4 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="{{ $icons['chevron'] }}" />
                                </svg>
                                    </button>
                                </li>
                            </template>
                        </ul>

                        <p x-show="visible().length === 0" x-cloak class="py-8 text-center text-xs text-slate-400"
                           x-text="search.trim() ? 'No students match &quot;' + search.trim() + '&quot; in this phase.' : copy[tab].empty"></p>
                    </aside>

                    @if ($canManage)
                            {{-- Review queue --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg text-slate-900">Review queue</h2>

                <ul class="mt-5 divide-y divide-slate-100">
                    @forelse ($queue as $item)
                        @php
                            $period = $item->period;
                            $due    = \App\Support\RequirementSchedule::dueDate($item->requirement, $period);
                            $late   = $due && $item->submitted_at && $item->submitted_at->startOfDay()->gt($due);
                        @endphp
                        <li class="py-4 first:pt-0" x-data="{ rejecting: false }">
                            <p class="text-sm font-semibold text-slate-900">{{ $item->student->full_name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ $item->requirement->name }}
                                @if ($period) · {{ \App\Support\RequirementSchedule::label($item->requirement, $period) }} @endif
                            </p>
                            <p class="mt-0.5 text-[11px] text-slate-400">
                                Submitted {{ $item->submitted_at?->diffForHumans() }}
                                @if ($late) · <span class="font-semibold text-rose-600">Late</span> @endif
                            </p>

                            @if ($item->file_path)
                                <a href="{{ \App\Support\Files::url('requirement', $item->id) }}" target="_blank" class="mt-1 inline-block text-[11px] font-semibold text-blue-600 hover:text-blue-700">View file</a>
                            @endif

                            <form method="POST" action="{{ route('requirements.review', $item) }}" class="mt-3">
                                @csrf @method('PATCH')

                                <div x-cloak x-show="rejecting" class="mb-2">
                                    <input name="remarks" placeholder="Reason for sending it back" class="{{ $field }}">
                                </div>

                                <div class="flex items-center gap-2">
                                    <button name="status" value="approved" x-show="!rejecting"
                                            class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">Approve</button>

                                    <button type="button" x-show="!rejecting" @click="rejecting = true"
                                            class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Reject</button>

                                    <button name="status" value="rejected" x-cloak x-show="rejecting"
                                            class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700">Send back</button>
                                    <button type="button" x-cloak x-show="rejecting" @click="rejecting = false"
                                            class="px-2 py-1.5 text-xs font-medium text-slate-500 hover:text-slate-800">Cancel</button>
                                </div>
                            </form>
                        </li>
                    @empty
                        <li class="py-10 text-center text-sm text-slate-400">Nothing to review.</li>
                    @endforelse
                </ul>
            </section>

                    @endif
                </div>
            </div>

            {{-- Student requirements slide-over --}}
            <div x-show="panel" x-cloak class="fixed inset-0 z-40">
                <div x-show="panel" x-transition.opacity @click="panel = false" class="absolute inset-0 bg-slate-900/30 backdrop-blur-sm"></div>

                <aside x-show="panel"
                       x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                       x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
                       class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col overflow-y-auto bg-white p-8 shadow-2xl sm:max-w-lg">

                    <button type="button" @click="panel = false" aria-label="Close"
                            class="absolute right-6 top-6 flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['close'] }}" /></svg>
                    </button>

                    <template x-if="student">
                        <div>
                            <span class="flex h-16 w-16 items-center justify-center rounded-full text-lg font-semibold" :class="student.tone" x-text="student.initials"></span>

                            <p class="mt-6 text-xs font-semibold uppercase tracking-wide text-blue-600">Student requirements</p>
                            <h2 class="mt-2 text-2xl font-normal tracking-tight text-slate-900" x-text="student.name"></h2>
                            <p class="mt-2 text-sm text-slate-400"><span x-text="student.program"></span> &middot; <span x-text="student.company"></span></p>

                            {{-- Phase status --}}
                            <div class="mt-6 rounded-xl px-4 py-3.5" :class="complete(current) ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="opacity-80"><span x-text="phaseLabels[tab]"></span> status</span>
                                    <span class="text-sm font-semibold" x-text="complete(current) ? 'Complete' : 'In progress'"></span>
                                </div>
                                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-white/70">
                                    <div class="h-full rounded-full transition-all" :class="complete(current) ? 'bg-emerald-500' : 'bg-amber-500'" :style="'width: ' + percent(current) + '%'"></div>
                                </div>
                                <p class="mt-2 text-[11px] opacity-80">
                                    <span x-text="approvedCount(current)"></span> of <span x-text="current.items.length"></span> one-time requirements approved
                                </p>
                            </div>

                            {{-- Requirement checklist --}}
                            <h3 class="mt-7 text-base font-medium text-slate-900" x-text="phaseLabels[tab]"></h3>
                            <ul class="mt-3 divide-y divide-slate-100 rounded-xl border border-slate-200">
                                <template x-for="item in current.items" :key="tab + item.id">
                                    <li class="flex items-center gap-3 px-4 py-3.5">
                                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full"
                                              :class="item.status === 'approved' ? 'bg-emerald-50 text-emerald-600' : (item.status === 'review' ? 'bg-amber-50 text-amber-600' : 'bg-rose-50 text-rose-500')">
                                            <svg x-show="item.status === 'approved'" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['check'] }}" /></svg>
                                <svg x-show="item.status === 'review'" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['clock'] }}" /></svg>
                                <svg x-show="item.status === 'missing' || item.status === 'rejected'" x-cloak class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['close'] }}" /></svg>
                                        </span>

                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-medium text-slate-900" x-text="item.title"></p>
                                            <p class="mt-0.5 text-[11px]"
                                               :class="item.status === 'approved' ? 'text-emerald-600' : (item.status === 'review' ? 'text-amber-600' : 'text-rose-500')"
                                               x-text="itemLabel(item.status)"></p>
                                        </div>

                                        @if ($canManage)
                                            <button type="button" x-show="item.status === 'review'" @click="act(item, 'validate')" :disabled="busy"
                                                    class="rounded-lg bg-emerald-600 px-3 py-1.5 text-[11px] font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-50">Validate</button>
                                            <button type="button" x-show="item.status === 'missing' || item.status === 'rejected'" x-cloak @click="act(item, 'receive')" :disabled="busy"
                                                    class="rounded-lg border border-slate-200 px-3 py-1.5 text-[11px] font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50">Mark received</button>
                                        @endif
                                    </li>
                                </template>
                            </ul>

                            <p x-show="err" x-cloak x-text="err" class="mt-3 text-xs text-rose-600"></p>
                            <p x-show="current.items.length === 0" x-cloak class="mt-3 text-center text-xs text-slate-400">No one-time requirements in this phase.</p>
                            <p class="mt-6 text-center text-[11px] leading-relaxed text-slate-400">
                                Monthly and weekly reports (DTR, accomplishment reports) are reviewed from the queue on the main page.
                            </p>
                        </div>
                    </template>
                </aside>
            </div>

            <script>
                document.addEventListener('alpine:init', () => {
                    Alpine.data('requirementsPage', () => ({
                        tab: 'before',
                        search: '',
                        students: @json($attention),
                        phaseLabels: @json($phaseLabels),
                        copy: @json($phaseCopy),
                        reviewUrl: @js(route('requirements.review', ['submission' => '__ID__'])),
                        currentId: null,
                        panel: false,
                        busy: false,
                        err: '',

                        get student() { return this.students.find(s => s.id === this.currentId) || null; },
                        get current() { return this.student ? this.cur(this.student) : { items: [] }; },
                        cur(s) { return s.phases[this.tab]; },
                        listedCount() { return this.students.filter(s => this.cur(s).listed).length; },
                        visible() {
                            const q = this.search.trim().toLowerCase();
                            return this.students.filter(s => {
                                const c = this.cur(s);
                                if (!c.listed) return false;
                                if (!q) return true;
                                const outstanding = c.items.filter(i => i.status !== 'approved').map(i => i.title);
                                return [s.name, s.program, s.company, ...outstanding].some(v => String(v).toLowerCase().includes(q));
                            });
                        },
                        open(id) { this.currentId = id; this.err = ''; this.panel = true; },
                        // Validate / mark received without leaving the panel: update the row in place
                        async act(item, kind) {
                            if (this.busy) return;
                            this.busy = true; this.err = '';
                            const fd = new FormData();
                            fd.append('_token', @js(csrf_token()));
                            let url;
                            if (kind === 'validate') {
                                url = this.reviewUrl.replace('__ID__', item.submission_id);
                                fd.append('_method', 'PATCH');
                                fd.append('status', 'approved');
                            } else {
                                url = @js(route('requirements.record'));
                                fd.append('student_id', this.student.id);
                                fd.append('requirement_id', item.id);
                                fd.append('status', 'submitted');
                            }
                            try {
                                const r = await fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                                const j = await r.json().catch(() => ({}));
                                if (!r.ok) throw new Error(j.message || Object.values(j.errors || {})[0]?.[0] || 'Could not save. Please try again.');
                                if (kind === 'validate') { item.status = 'approved'; }
                                else { item.status = 'review'; item.submission_id = j.id; }
                                Object.values(this.student.phases).forEach(p => { p.listed = p.items.some(i => i.status !== 'approved'); });
                            } catch (e) {
                                this.err = e.message;
                            } finally {
                                this.busy = false;
                            }
                        },
                        approvedCount(c) { return c.items.filter(i => i.status === 'approved').length; },
                        remaining(c) { return c.items.length - this.approvedCount(c); },
                        complete(c) { return this.remaining(c) === 0; },
                        percent(c) { return c.items.length ? Math.round(this.approvedCount(c) / c.items.length * 100) : 0; },
                        summary(c) {
                            const n = this.remaining(c);
                            return n + (n === 1 ? ' item outstanding' : ' items outstanding');
                        },
                        itemLabel(status) {
                            return { approved: 'Approved', review: 'Submitted, needs validation', rejected: 'Sent back, not resubmitted', missing: 'Not submitted' }[status];
                        },
                    }));
                });
            </script>
        </div>

        {{-- Requirement modal (create / edit) --}}
        <div x-cloak x-show="reqOpen" x-transition.opacity @keydown.escape.window="reqOpen = false"
             class="fixed inset-0 z-40 flex items-center justify-center bg-slate-900/40 p-4">
            <div @click.outside="reqOpen = false" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-slate-900" x-text="mode === 'edit' ? 'Edit requirement' : 'Add requirement'"></h2>
                    <button type="button" @click="reqOpen = false" class="text-slate-400 hover:text-slate-600" aria-label="Close">✕</button>
                </div>

                <form method="POST" :action="action" class="mt-5 space-y-4">
                    @csrf
                    <template x-if="mode === 'edit'">
                        <div>
                            <input type="hidden" name="_method" value="PUT">
                            <input type="hidden" name="edit_id" :value="editId">
                        </div>
                    </template>

                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Name</span>
                        <input name="name" x-model="form.name" required class="{{ $field }}">
                        @error('name', 'requirement') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Description (optional)</span>
                        <textarea name="description" x-model="form.description" rows="3" class="{{ $field }}"></textarea>
                    </label>

                    <div class="grid grid-cols-2 gap-4">
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">Phase</span>
                            <select name="phase" x-model="form.phase" class="{{ $field }}">
                                @foreach ($phases as $value => $label) <option value="{{ $value }}">{{ $label }}</option> @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">Repeats</span>
                            <select name="recurrence" x-model="form.recurrence" class="{{ $field }}">
                                @foreach (\App\Models\Requirement::RECURRENCES as $value => $label) <option value="{{ $value }}">{{ $label }}</option> @endforeach
                            </select>
                        </label>
                    </div>

                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Who provides it</span>
                        <select name="type" x-model="form.type" class="{{ $field }}">
                            @foreach (\App\Models\Requirement::TYPES as $value => $label) <option value="{{ $value }}">{{ $label }}</option> @endforeach
                        </select>
                    </label>

                    <label class="block" x-cloak x-show="form.recurrence === 'none'">
                        <span class="text-xs font-semibold text-slate-500">Deadline (optional)</span>
                        <input type="date" name="due_on" x-model="form.due_on" class="{{ $field }}">
                    </label>
                    <p class="text-[11px] text-slate-400" x-cloak x-show="form.recurrence === 'monthly'">Monthly items are due on the first Wednesday of the following month.</p>
                    <p class="text-[11px] text-slate-400" x-cloak x-show="form.recurrence === 'weekly'">Weekly items are due on the Wednesday of the following week.</p>

                    <fieldset class="rounded-xl border border-slate-200 p-4">
                        <legend class="px-1 text-xs font-semibold text-slate-500">Applies to</legend>
                        <p class="text-[11px] text-slate-400" x-show="form.programs.length === 0">Every program in your college. Tick programs to limit it to them.</p>
                        <p class="text-[11px] text-slate-400" x-cloak x-show="form.programs.length > 0">Only students of the ticked programs.</p>
                        <div class="mt-3 space-y-2">
                            @foreach ($programs as $prog)
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="flex items-center gap-2 text-sm text-slate-600">
                                        <input type="checkbox" name="programs[]" value="{{ $prog->id }}" x-model.number="form.programs"
                                               class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                        <span class="font-medium">{{ $prog->name }}</span>
                                    </label>
                                    <input type="date" name="program_due[{{ $prog->id }}]" x-model="form.program_due[{{ $prog->id }}]"
                                           x-cloak x-show="form.recurrence === 'none' && form.programs.includes({{ $prog->id }})"
                                           title="Deadline for {{ $prog->name }} (optional; otherwise the deadline above)"
                                           class="rounded-lg border border-slate-200 px-2 py-1 text-xs text-slate-600">
                                </div>
                            @endforeach
                        </div>
                    </fieldset>

                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="is_required" value="1" x-model="form.is_required" class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        Required (for every student it applies to)
                    </label>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="reqOpen = false" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-800">Cancel</button>
                        <button class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700"
                                x-text="mode === 'edit' ? 'Save changes' : 'Add requirement'"></button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Record submission modal --}}
        <div x-cloak x-show="recOpen" x-transition.opacity @keydown.escape.window="recOpen = false"
             class="fixed inset-0 z-40 flex items-center justify-center bg-slate-900/40 p-4">
            <div @click.outside="recOpen = false" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-slate-900">Record submission</h2>
                    <button type="button" @click="recOpen = false" class="text-slate-400 hover:text-slate-600" aria-label="Close">✕</button>
                </div>
                <p class="mt-1 text-xs text-slate-400">For PDOS attendance, an HTE evaluation you received, or hard copies handed to you.</p>

                <form method="POST" action="{{ route('requirements.record') }}" class="mt-5 space-y-4">
                    @csrf

                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Student</span>
                        <select name="student_id" required class="{{ $field }}">
                            <option value="">Select a student</option>
                            @foreach ($students as $s)
                                <option value="{{ $s->id }}" @selected((string) old('student_id') === (string) $s->id)>{{ $s->last_name }}, {{ $s->first_name }} ({{ $s->student_number }})</option>
                            @endforeach
                        </select>
                        @error('student_id', 'record') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Requirement</span>
                        <select name="requirement_id" x-model="recId" required class="{{ $field }}">
                            <option value="">Select a requirement</option>
                            @foreach ($phases as $phaseKey => $phaseLabel)
                                <optgroup label="{{ $phaseLabel }}">
                                    @foreach ($rows->filter(fn ($r) => $r['requirement']->phase === $phaseKey) as $row)
                                        <option value="{{ $row['requirement']->id }}">{{ $row['requirement']->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('requirement_id', 'record') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>

                    <template x-if="recurrenceMap[recId] === 'monthly'">
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">Month covered</span>
                            <input type="month" name="period" value="{{ old('period') }}" placeholder="2026-10" class="{{ $field }}">
                            @error('period', 'record') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                    </template>
                    <template x-if="recurrenceMap[recId] === 'weekly'">
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">Week covered</span>
                            <input type="week" name="period" value="{{ old('period') }}" placeholder="2026-W44" class="{{ $field }}">
                            @error('period', 'record') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                    </template>

                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Status</span>
                        <select name="status" class="{{ $field }}">
                            <option value="approved" @selected(old('status', 'approved') === 'approved')>Approved / completed</option>
                            <option value="submitted" @selected(old('status') === 'submitted')>Awaiting review</option>
                        </select>
                    </label>

                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Remarks (optional)</span>
                        <input name="remarks" value="{{ old('remarks') }}" class="{{ $field }}">
                    </label>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="recOpen = false" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-800">Cancel</button>
                        <button class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>

@php
    $badge = ['pending' => 'bg-amber-50 text-amber-700', 'active' => 'bg-emerald-50 text-emerald-700', 'suspended' => 'bg-rose-50 text-rose-700'];
@endphp
<x-layouts.app title="Faculty supervisors">

    <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">{{ $college->name }}</p>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Faculty supervisors</h1>
    </div>

    @if (session('status')) <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div> @endif
    @if (session('error')) <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div> @endif
    @if ($errors->any()) <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div> @endif

    <div class="mt-8 space-y-6">
        @forelse ($faculty as $f)
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm" x-data="{ open: {{ $f->status === 'pending' ? 'true' : 'false' }} }">
                <header class="flex flex-wrap items-center justify-between gap-4 p-5">
                    <div class="flex items-center gap-4">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-sm font-bold text-blue-700">{{ $f->initials }}</span>
                        <div>
                            <p class="text-base font-medium text-slate-900">{{ $f->full_name }}
                                <span class="ml-2 rounded-full px-2.5 py-0.5 text-[10px] font-semibold {{ $badge[$f->status] ?? $badge['pending'] }}">{{ ucfirst($f->status) }}</span>
                            </p>
                            <p class="text-xs text-slate-400">{{ $f->email }} · {{ $f->assigned->count() }} {{ \Illuminate\Support\Str::plural('intern', $f->assigned->count()) }} assigned</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if ($f->status !== 'active')
                            <form method="POST" action="{{ route('college.faculty.status', $f) }}">@csrf @method('PATCH')
                                <input type="hidden" name="status" value="active">
                                <button class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">{{ $f->status === 'pending' ? 'Approve' : 'Reactivate' }}</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('college.faculty.status', $f) }}" onsubmit="return confirm('Suspend {{ addslashes($f->full_name) }}?')">@csrf @method('PATCH')
                                <input type="hidden" name="status" value="suspended">
                                <button class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Suspend</button>
                            </form>
                        @endif
                        <button type="button" @click="open = !open" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50" x-text="open ? 'Hide' : 'Manage'"></button>
                    </div>
                </header>

                <div x-cloak x-show="open" class="grid gap-6 border-t border-slate-100 p-5 lg:grid-cols-2">
                    {{-- Companies --}}
                    <form method="POST" action="{{ route('college.faculty.companies', $f) }}">
                        @csrf @method('PUT')
                        <h3 class="text-sm font-semibold text-slate-900">Companies followed</h3>
                        <div class="mt-3 max-h-64 space-y-2 overflow-y-auto pr-1">
                            @forelse ($companies as $c)
                                <label class="flex items-center gap-2 text-sm text-slate-600">
                                    <input type="checkbox" name="company_ids[]" value="{{ $c->id }}" @checked(in_array($c->id, $f->company_ids)) class="h-4 w-4 rounded border-slate-300 text-blue-600">
                                    {{ $c->name }}
                                    @if (isset($owner[$c->id]) && ! in_array($c->id, $f->company_ids))
                                        <span class="text-[11px] text-slate-400">· {{ $owner[$c->id] }}</span>
                                    @endif
                                </label>
                            @empty
                                <p class="text-xs text-slate-400">{{ $college->code }} has no partner companies yet. Add them under College companies.</p>
                            @endforelse
                        </div>
                        <button class="mt-4 rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Save companies</button>
                        <p class="mt-2 text-[11px] text-slate-400">The interns placed at these companies follow this supervisor. Ticking a company another supervisor has moves it here.</p>
                    </form>

                    {{-- Interns --}}
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Assigned interns</h3>
                        <ul class="mt-3 divide-y divide-slate-100 rounded-xl border border-slate-100">
                            @forelse ($f->assigned as $s)
                                <li class="flex items-center justify-between gap-3 px-3 py-2 text-sm">
                                    <span class="text-slate-700">{{ $s->full_name }} <span class="text-xs text-slate-400">{{ $s->company?->name ?? $s->program?->code }}</span></span>
                                    <form method="POST" action="{{ route('college.faculty.release', [$f, $s]) }}">@csrf @method('DELETE')
                                        <button class="text-xs font-semibold text-rose-600 hover:text-rose-700">Remove</button>
                                    </form>
                                </li>
                            @empty
                                <li class="px-3 py-3 text-xs text-slate-400">No interns assigned yet.</li>
                            @endforelse
                        </ul>

                        @if ($f->available->count())
                            <form method="POST" action="{{ route('college.faculty.assign', $f) }}" class="mt-4">
                                @csrf
                                <label class="text-xs font-semibold text-slate-600">Assign placed interns without a supervisor</label>
                                <select name="student_ids[]" multiple size="5"
                                        class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                                    @foreach ($f->available as $s)
                                        <option value="{{ $s->id }}">{{ $s->full_name }} ({{ $s->company?->name }})</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-[11px] text-slate-400">Hold Ctrl (⌘ on Mac) to pick several.</p>
                                <button class="mt-2 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">Assign selected</button>
                            </form>
                        @else
                            <p class="mt-4 text-xs text-slate-400">Every intern placed at this supervisor's companies is already assigned.</p>
                        @endif
                    </div>
                </div>
            </section>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                <p class="text-base font-semibold text-slate-900">No faculty supervisors yet</p>
                <p class="mt-1 text-sm text-slate-500">Supervisors who choose {{ $college->name }} when signing up will appear here for approval.</p>
            </div>
        @endforelse
    </div>
</x-layouts.app>

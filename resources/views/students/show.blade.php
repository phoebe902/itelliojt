@php
    $isStaff= in_array(auth()->user()->role, [App\Enums\UserRole::Coordinator, App\Enums\UserRole::Administrator], true);
    $backUrl = $isStaff ? route ('students.index') : route('faculty.students.index');
    $statusStyle = [
        'approved'  => 'bg-emerald-50 text-emerald-700',
        'submitted' => 'bg-blue-50 text-blue-700',
        'rejected'  => 'bg-rose-50 text-rose-700',
        'missing'   => 'bg-slate-100 text-slate-500',
    ];

    $approvedWord = ['document' => 'Approved', 'participation' => 'Attended', 'received' => 'Received'];

    $statusLabel = fn ($status, $type) => match ($status) {
        'approved'  => $approvedWord[$type] ?? 'Approved',
        'submitted' => 'Awaiting review',
        'rejected'  => 'Rejected',
        default     => 'Not submitted',
    };

    $progress = $student->progress;
@endphp

<x-layouts.app :title="$student->full_name">

    <a href="{{ $backUrl }}" class="text-xs font-semibold text-slate-400 hover:text-blue-700">&larr; {{ $isStaff ? 'Students' : 'My students' }}</a>
    {{-- Header --}}
    <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
       
        <div class="flex items-center gap-5">
            <span class="flex h-16 w-16 items-center justify-center rounded-2xl text-lg font-semibold {{ $student->risk_level->avatar() }}">{{ $student->initials }}</span>
            <div>
                <h1 class="text-2xl font-normal tracking-tight text-slate-900">{{ $student->full_name }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    <p class="mt-1 text-xs text-slate-400">Faculty supervisor: {{ $student->faculty?->full_name ?? 'Not assigned' }}</p>
                    {{ $student->student_number }}
                    @if ($student->program) · {{ $student->program->code }} @endif
                </p>
                <span class="mt-2 inline-block rounded-full px-3 py-1 text-[11px] font-semibold {{ $student->risk_level->badge() }}">{{ $student->risk_level->label() }}</span>
            </div>
        </div>
         @if ($isStaff)

        <div class="flex items-center gap-3">
            <a href="{{ route('students.edit', $student) }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 shadow-sm hover:bg-slate-50">Edit</a>
            <form method="POST" action="{{ route('students.destroy', $student) }}"
                  onsubmit="return confirm('Remove {{ addslashes($student->full_name) }}? Their requirements, placements and evaluations will be deleted too.')">
                @csrf @method('DELETE')
                <button class="rounded-xl px-4 py-2.5 text-sm font-semibold text-rose-600 hover:bg-rose-50">Delete</button>
            </form>
        </div>
    </div>
    @endif

    @if (session('status'))
        <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
    @endif

    {{-- Sign-in details, shown once right after creating the account --}}
    @if ($isStaff && ($new = session('new_account')))
        <div class="mt-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
            <p class="font-semibold">Give these sign-in details to the student</p>
            <p class="mt-1">Username: <span class="font-mono font-semibold">{{ $new['username'] }}</span>
                @if ($new['password']) &nbsp;·&nbsp; Temporary password: <span class="font-mono font-semibold">{{ $new['password'] }}</span> @endif</p>
            @if ($new['password']) <p class="mt-1 text-xs text-blue-700">This password is shown only once. The student can change it after signing in.</p> @endif
        </div>
    @endif

    {{-- No account yet: staff can create one --}}
    @if ($isStaff && ! \App\Models\User::whereRaw('LOWER(student_number) = ?', [mb_strtolower($student->student_number)])->exists())
        <section class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3" x-data="{ open: {{ $errors->hasAny(['username', 'email', 'password']) ? 'true' : 'false' }} }">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm font-semibold text-amber-900">No account yet <span class="font-normal text-amber-800">&middot; this student cannot sign in</span></p>
                <button type="button" @click="open = ! open" x-show="! open" class="rounded-lg bg-amber-500 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-600">Create account</button>
            </div>
            <form x-show="open" x-cloak method="POST" action="{{ route('students.account.store', $student) }}" class="mt-3 grid gap-3 sm:grid-cols-3">
                @csrf
                <label class="block"><span class="text-[11px] font-semibold text-amber-900">Username</span>
                    <input name="username" value="{{ old('username', $student->student_number) }}" required class="mt-1 w-full rounded-lg border border-amber-200 bg-white px-3 py-2 text-sm"></label>
                <label class="block"><span class="text-[11px] font-semibold text-amber-900">Email</span>
                    <input type="email" name="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-lg border border-amber-200 bg-white px-3 py-2 text-sm"></label>
                <label class="block" x-data="{ show: false }"><span class="text-[11px] font-semibold text-amber-900">Password</span>
                    <span class="relative mt-1 block">
                        <input :type="show ? 'text' : 'password'" name="password" autocomplete="new-password" class="w-full rounded-lg border border-amber-200 bg-white py-2 pl-3 pr-14 text-sm">
                        <button type="button" @click="show = ! show" class="absolute inset-y-0 right-0 px-3 text-[11px] font-semibold text-amber-700 hover:text-amber-900" x-text="show ? 'Hide' : 'Show'">Show</button>
                    </span></label>
                @if ($errors->hasAny(['username', 'email', 'password']))
                    <p class="text-xs text-rose-600 sm:col-span-3">{{ $errors->first('username') ?: ($errors->first('email') ?: $errors->first('password')) }}</p>
                @endif
                <div class="flex gap-2 sm:col-span-3">
                    <button class="rounded-lg bg-amber-500 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-600">Create account</button>
                    <button type="button" @click="open = false" class="rounded-lg px-3 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-100">Cancel</button>
                </div>
            </form>
        </section>
    @endif

    <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-[2fr_1fr]">

        {{-- Left: progress + requirement checklist --}}
        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-end justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">OJT progress</h2>
                    </div>
                    <p class="text-2xl font-semibold text-slate-900">{{ $progress }}%</p>
                </div>
                <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-200">
                    <div class="h-full rounded-full bg-blue-600" style="width: {{ $progress }}%"></div>
                </div>
                <p class="mt-2 text-xs text-slate-500">{{ $student->rendered_hours }} of {{ $student->required_hours }} hours</p>
            </section>

            @include('students._risk-analysis', ['riskInfo' => $riskInfo, 'riskTrend' => $riskTrend, 'plan' => $plan])

            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="border-b border-slate-100 px-6 py-4">
                    <h2 class="text-base font-semibold text-slate-900">Requirements</h2>
                </header>

                @foreach (\App\Models\Requirement::PHASES as $phaseKey => $phaseLabel)
                    <div class="border-b border-slate-100 last:border-b-0">
                        <p class="bg-slate-50 px-6 py-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $phaseLabel }}</p>

                        <ul class="divide-y divide-slate-100">
                            @foreach ($checklist[$phaseKey] ?? [] as $entry)
                                @php $req = $entry['requirement']; @endphp
                                <li class="px-6 py-4">
                                    <div class="flex items-start justify-between gap-4">
                                        <p class="text-sm font-medium text-slate-800">{{ $req->name }}</p>

                                        @if ($req->recurrence === 'none')
                                            @php
                                                $sub    = $entry['items'][0]['submission'];
                                                $status = $sub?->status ?? 'missing';
                                            @endphp
                                            <span class="shrink-0 rounded-full px-3 py-1 text-[11px] font-semibold {{ $statusStyle[$status] }}">{{ $statusLabel($status, $req->type) }}</span>
                                        @endif
                                    </div>

                                    @if ($req->recurrence !== 'none')
                                        @if (empty($entry['items']))
                                            <p class="mt-2 text-xs text-slate-400">Nothing due yet. This starts after the placement begins.</p>
                                        @else
                                            <div class="mt-2 flex flex-wrap gap-1.5">
                                                @foreach ($entry['items'] as $item)
                                                    @php $status = $item['submission']?->status ?? 'missing'; @endphp
                                                    <span class="rounded-md px-2 py-1 text-[10px] font-semibold {{ $statusStyle[$status] }}"
                                                          title="{{ $statusLabel($status, $req->type) }}">{{ $item['label'] }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </section>
        </div>

        {{-- Right: placement + evaluations --}}
        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">Placement</h2>
                    @if($isStaff && auth()->user()->role !== \App\Enums\UserRole::Administrator)
                    <a href="{{ Route::has('placements.index') ? route('placements.index') : '#' }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Manage</a>
                    @endif
                </div>
                @if ($placement)
                    <p class="mt-4 text-sm font-semibold text-slate-900">{{ $placement->company->name }}</p>
                    <p class="text-xs text-slate-400">{{ $placement->company->industry }}</p>
                    <dl class="mt-4 space-y-2 text-xs">
                        <div class="flex justify-between"><dt class="text-slate-400">Supervisor</dt><dd class="font-medium text-slate-700">{{ $placement->company->supervisor_name ?? '—' }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-400">Started</dt><dd class="font-medium text-slate-700">{{ $placement->start_date->format('M j, Y') }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-400">Ends</dt><dd class="font-medium text-slate-700">{{ $placement->end_date?->format('M j, Y') ?? 'Not set' }}</dd></div>
                    </dl>
                @else
                    <p class="mt-4 text-sm text-slate-500">Not placed yet.</p>
                @endif

                @if ($student->placements->where('status', '!=', 'active')->isNotEmpty())
                    <p class="mt-5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">History</p>
                    <ul class="mt-2 space-y-2 text-xs text-slate-500">
                        @foreach ($student->placements->where('status', '!=', 'active')->sortByDesc('start_date') as $old)
                            <li class="flex justify-between gap-3">
                                <span>{{ $old->company->name }}</span>
                                <span class="shrink-0 capitalize text-slate-400">{{ $old->status }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">Evaluations</h2>

                <ul class="mt-4 divide-y divide-slate-100">
                    @forelse ($evaluations as $evaluation)
                        <li class="flex items-center justify-between py-3 text-sm">
                            <div>
                                <p class="font-medium capitalize text-slate-800">{{ $evaluation->term }}</p>
                                <p class="text-[11px] text-slate-400">{{ $evaluation->evaluator_name ?? '—' }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-semibold text-blue-600">{{ $evaluation->score ?? '—' }}</p>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $evaluation->status->badge() }}">{{ $evaluation->status->label() }}</span>
                            </div>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-slate-400">No evaluations yet.</li>
                    @endforelse
                </ul>
            </section>
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="text-base font-semibold text-slate-900">Progress notes</h2>

    @error('body', 'note') <p class="mt-3 text-xs text-rose-600">{{ $message }}</p> @enderror

    <form method="POST" action="{{ route('notes.store', $student) }}" class="mt-4 space-y-3">
        @csrf
        <textarea name="body" rows="3" required maxlength="1000" placeholder="Write a progress note…"
                  class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">{{ old('body') }}</textarea>
        <div class="flex items-center justify-between">
            <label class="flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="is_flagged" value="1" class="h-4 w-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                Flag for the coordinator
            </label>
            <button class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">Add note</button>
        </div>
    </form>

    <ul class="mt-5 divide-y divide-slate-100">
        @forelse ($notes as $note)
            <li class="py-4">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm leading-relaxed text-slate-700">{{ $note->body }}</p>
                    @if ($note->is_flagged)
                        <span @class([
                            'shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold',
                            'bg-rose-50 text-rose-700' => ! $note->resolved_at,
                            'bg-slate-100 text-slate-500' => $note->resolved_at,
                        ])>{{ $note->resolved_at ? 'Resolved' : 'Flagged' }}</span>
                    @endif
                </div>
                <p class="mt-1 text-[11px] text-slate-400">{{ $note->author?->full_name ?? 'Unknown' }} · {{ $note->created_at->diffForHumans() }}</p>

                <div class="mt-2 flex gap-3">
                    @if ($isStaff && $note->is_flagged && ! $note->resolved_at)
                        <form method="POST" action="{{ route('notes.resolve', $note) }}">@csrf @method('PATCH')
                            <button class="text-[11px] font-semibold text-emerald-600 hover:text-emerald-700">Mark resolved</button>
                        </form>
                    @endif
                    @if ($isStaff || $note->author_id === auth()->id())
                        <form method="POST" action="{{ route('notes.destroy', $note) }}" onsubmit="return confirm('Delete this note?')">@csrf @method('DELETE')
                            <button class="text-[11px] font-semibold text-rose-600 hover:text-rose-700">Delete</button>
                        </form>
                    @endif
                </div>
            </li>
        @empty
            <li class="py-6 text-center text-sm text-slate-400">No notes yet.</li>
        @endforelse
    </ul>
</section>
        </div>
    </div>
</x-layouts.app>
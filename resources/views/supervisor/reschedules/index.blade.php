<x-layouts.app title="Due date requests">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Company supervisor</p>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Due date requests</h1>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
        @endif

        {{-- Catch-up plans chosen by interns who are at risk --}}
        @if ($planRequests->isNotEmpty() || $planHistory->isNotEmpty())
            <section class="mt-8 space-y-4">
                <h2 class="text-lg text-slate-900">Catch-up plans <span class="text-sm text-slate-400">({{ $planRequests->count() }} waiting)</span></h2>
                @foreach ($planRequests as $c)
                    <article class="rounded-2xl border border-amber-200 bg-white p-6 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-slate-900">{{ $c->student->full_name }}</p>
                                <p class="mt-0.5 text-xs text-slate-400">Chose &ldquo;{{ ['standard' => 'Submit every task on time', 'longer' => 'Longer duty days', 'weekend' => 'Add weekend duty'][$c->plan] ?? $c->plan }}&rdquo;
                                    &middot; {{ $c->schedule }} &middot; sent {{ $c->created_at->diffForHumans() }}</p>
                            </div>
                            @if ($c->expected_finish)
                                <p class="text-xs text-slate-500">All credited by about <span class="font-semibold text-slate-800">{{ $c->expected_finish->format('M j') }}</span></p>
                            @endif
                        </div>

                        @if (! empty($c->proposal))
                            <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-400">If you agree, these weeks move</p>
                            <ul class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-100 text-sm">
                                @foreach ($c->proposal as $row)
                                    <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-2">
                                        <span class="text-slate-700">Week {{ $row['week_no'] }} &middot; {{ $row['title'] }}</span>
                                        <span class="text-xs text-slate-500">due {{ \Illuminate\Support\Carbon::parse($row['from_due'])->format('M j') }} <span class="text-slate-300">&rarr;</span> <span class="font-semibold text-slate-800">{{ \Illuminate\Support\Carbon::parse($row['to_due'])->format('M j') }}</span></span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <form method="POST" action="{{ route('supervisor.catchups.decide', $c) }}" class="mt-4 flex flex-wrap items-center gap-3">
                            @csrf @method('PATCH')
                            <input type="text" name="response" maxlength="300" placeholder="Reply (optional)"
                                   class="min-w-[14rem] flex-1 rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <button name="decision" value="declined" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Decline</button>
                            <button name="decision" value="accepted" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Agree and rearrange</button>
                        </form>
                    </article>
                @endforeach

                @if ($planHistory->isNotEmpty())
                    <ul class="divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white shadow-sm">
                        @foreach ($planHistory as $c)
                            <li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm">
                                <span class="text-slate-700">{{ $c->student->full_name }} &middot; {{ ucfirst($c->plan) }} plan</span>
                                <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $c->status === 'accepted' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $c->status === 'accepted' ? 'Agreed' : 'Declined' }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        <section class="mt-8 space-y-4">
            <h2 class="text-lg text-slate-900">Waiting for your decision <span class="text-sm text-slate-400">({{ $pending->count() }})</span></h2>
            @forelse ($pending as $r)
                <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $r->student->full_name }}</p>
                            <p class="mt-0.5 text-xs text-slate-400">Week {{ $r->task->week_no }} &middot; {{ $r->task->title }} &middot; asked {{ $r->created_at->diffForHumans() }}</p>
                        </div>
                        <p class="text-sm font-medium text-slate-700">{{ $r->current_due_on->format('M j') }} <span class="text-slate-400">&rarr;</span> {{ $r->proposed_due_on->format('M j') }}
                            <span class="text-xs font-normal text-slate-400">({{ (int) $r->current_due_on->diffInDays($r->proposed_due_on) }} days)</span></p>
                    </div>
                    <p class="mt-3 text-sm text-slate-600">&ldquo;{{ $r->reason }}&rdquo;</p>

                    <form method="POST" action="{{ route('supervisor.reschedules.decide', $r) }}" class="mt-4 flex flex-wrap items-center gap-3">
                        @csrf @method('PATCH')
                        <input type="text" name="response" maxlength="300" placeholder="Reply (optional)"
                               class="min-w-[14rem] flex-1 rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <button name="decision" value="declined" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Decline</button>
                        <button name="decision" value="approved" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Move the date</button>
                    </form>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center text-sm text-slate-400">No pending requests.</div>
            @endforelse
        </section>

        @if ($history->isNotEmpty())
            <section class="mt-10">
                <h2 class="text-lg text-slate-900">Recently answered</h2>
                <ul class="mt-4 divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white shadow-sm">
                    @foreach ($history as $r)
                        <li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm">
                            <span class="text-slate-700">{{ $r->student->full_name }} &middot; week {{ $r->task->week_no }} &middot; {{ $r->proposed_due_on->format('M j') }}</span>
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $r->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ ucfirst($r->status) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layouts.app>

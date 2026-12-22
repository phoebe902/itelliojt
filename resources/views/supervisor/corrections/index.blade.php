<x-layouts.app title="Attendance corrections">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Company supervisor</p>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Attendance corrections</h1>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
        @endif

        <section class="mt-8 space-y-4">
            <h2 class="text-lg text-slate-900">Waiting for your decision <span class="text-sm text-slate-400">({{ $pending->count() }})</span></h2>
            @forelse ($pending as $c)
                <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" x-data="{ note: '' }">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $c->student->full_name }}</p>
                            <p class="mt-0.5 text-xs text-slate-400">{{ $c->log_date->format('l, M j, Y') }} · requested {{ $c->created_at->diffForHumans() }}</p>
                        </div>
                        <p class="text-sm font-medium text-slate-700">
                            {{ \Illuminate\Support\Carbon::parse($c->time_in)->format('g:i A') }} – {{ \Illuminate\Support\Carbon::parse($c->time_out)->format('g:i A') }}
                        </p>
                    </div>
                    <p class="mt-3 text-sm text-slate-600">“{{ $c->reason }}”</p>

                    <form method="POST" action="{{ route('supervisor.corrections.decide', $c) }}" class="mt-4 flex flex-wrap items-center gap-3">
                        @csrf @method('PATCH')
                        <input type="text" name="response" x-model="note" maxlength="300" placeholder="Reply (optional)"
                               class="min-w-[14rem] flex-1 rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <button name="decision" value="rejected" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Decline</button>
                        <button name="decision" value="approved" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Approve</button>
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
                    @foreach ($history as $c)
                        <li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm">
                            <span class="text-slate-700">{{ $c->student->full_name }} · {{ $c->log_date->format('M j') }}</span>
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $c->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ ucfirst($c->status) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layouts.app>

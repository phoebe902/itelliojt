<x-layouts.app title="Rest-day work">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Company supervisor</p>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Rest-day work</h1>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
        @endif

        <section class="mt-8 space-y-4">
            <h2 class="text-lg text-slate-900">Waiting for your decision <span class="text-sm text-slate-400">({{ $pending->count() }})</span></h2>
            @forelse ($pending as $r)
                @php $label = \App\Support\WorkCalendar::restLabel($r->work_date); @endphp
                <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $r->student->full_name }}</p>
                            <p class="mt-0.5 text-xs text-slate-400">Asked {{ $r->created_at->diffForHumans() }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-medium text-slate-700">{{ $r->work_date->format('l, M j') }}</p>
                            <p class="text-xs text-slate-400">{{ $label ?? 'Regular duty day' }}</p>
                        </div>
                    </div>
                    <p class="mt-3 text-sm text-slate-600">&ldquo;{{ $r->reason }}&rdquo;</p>
                    <p class="mt-2 text-xs">
                        <span class="rounded-full px-2.5 py-1 font-semibold {{ $r->risk_level === 'high' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700' }}">
                            Forecast: {{ $r->risk_level === 'high' ? 'high risk' : 'medium risk' }} when asked
                        </span>
                    </p>

                    <form method="POST" action="{{ route('supervisor.restdays.decide', $r) }}" class="mt-4 flex flex-wrap items-center gap-3">
                        @csrf @method('PATCH')
                        <input type="text" name="response" maxlength="300" placeholder="Reply (optional)"
                               class="min-w-[14rem] flex-1 rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <button name="decision" value="declined" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Decline</button>
                        <button name="decision" value="approved" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Allow this day</button>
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
                            <span class="text-slate-700">{{ $r->student->full_name }} &middot; {{ $r->work_date->format('D, M j') }}</span>
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $r->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ ucfirst($r->status) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layouts.app>

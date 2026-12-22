<x-layouts.app title="Start dates">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Company supervisor</p>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Start dates</h1>
        <p class="mt-2 max-w-2xl text-sm text-slate-500">An intern can only log attendance once you set their start date. Their logs open on that date, and not before.</p>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>
        @endif

        @if ($waiting)
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                {{ $waiting }} {{ \Illuminate\Support\Str::plural('intern', $waiting) }} cannot log attendance until you set a start date.
            </div>
        @endif
    </div>

    <section class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <th class="px-6 py-4">Intern</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Start date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $r)
                        @php
                            $s = $r['student']; $p = $r['placement'];
                            $locked = $r['hasLogs'] && $r['state'] !== 'awaiting';
                            $chip = ['awaiting' => ['Waiting for start date', 'bg-amber-50 text-amber-700'], 'scheduled' => ['Starts ' . $p?->start_date?->format('M j'), 'bg-blue-50 text-blue-700'], 'open' => ['Logs open', 'bg-emerald-50 text-emerald-700']][$r['state']];
                        @endphp
                        <tr>
                            <td class="px-6 py-4">
                                <a href="{{ route('supervisor.interns.show', $s->id) }}" class="text-sm font-semibold text-slate-900 hover:text-blue-700 hover:underline">{{ $s->full_name }}</a>
                                <p class="text-xs text-slate-400">{{ $s->student_number }}{{ $s->program ? ' · ' . $s->program->code : '' }}</p>
                            </td>
                            <td class="px-6 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $chip[1] }}">{{ $chip[0] }}</span></td>
                            <td class="px-6 py-4">
                                @if ($locked)
                                    <span class="text-sm text-slate-600">{{ $p->start_date?->format('M j, Y') }}</span>
                                    <span class="ml-2 text-[11px] text-slate-400">has logs, fixed</span>
                                @else
                                    <form method="POST" action="{{ route('supervisor.starts.store', $s->id) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="date" name="start_date" required value="{{ old('start_date', ($r['state'] === 'awaiting' ? today() : $p?->start_date)?->toDateString()) }}"
                                               min="{{ today()->subDays(60)->toDateString() }}" max="{{ today()->addDays(120)->toDateString() }}"
                                               class="rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                                        <button data-confirm="Set {{ $s->full_name }}'s start date? Their attendance logs will open on that date." class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                            {{ $r['state'] === 'awaiting' ? 'Set start date and open logs' : 'Update date' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-6 py-12 text-center text-sm text-slate-400">No interns are placed with your company yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>

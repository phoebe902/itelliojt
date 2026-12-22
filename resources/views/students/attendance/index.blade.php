@php
    $icons = [
        'clock'    => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'calendar' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
        'check'    => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'alert'    => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-4.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z',
    ];


    $statusStyles = [
        'Present' => 'bg-emerald-50 text-emerald-700',
        'Late'    => 'bg-amber-50 text-amber-700',
        'Absent'  => 'bg-rose-50 text-rose-700',
    ];


@endphp

<x-layouts.app title="Attendance">

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Daily time record</p>
            <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Attendance</h1>
        </div>

        <div x-data="{ open: @js($errors->hasBag('correction')) }">
            <button type="button" @click="open = true"
                    class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                Request correction
            </button>

            <div x-cloak x-show="open" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4" @keydown.escape.window="open = false">
                <form method="POST" action="{{ route('student.attendance.corrections.store') }}" @click.outside="open = false"
                      class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                    @csrf
                    <h2 class="text-xl text-slate-900">Request a correction</h2>
                    <p class="mt-1 text-xs text-slate-500">Forgot to clock in or out? Enter the real times for that day. Your supervisor will review it.</p>

                    @php $fld = 'mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20'; @endphp
                    <div class="mt-5 grid grid-cols-2 gap-4">
                        <label class="col-span-2 block">
                            <span class="text-xs font-semibold text-slate-700">Date</span>
                            <input type="date" name="log_date" required value="{{ old('log_date') }}"
                                   min="{{ today()->subDays(14)->toDateString() }}" max="{{ today()->toDateString() }}" class="{{ $fld }}">
                            @error('log_date', 'correction') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-700">Time in</span>
                            <input type="time" name="time_in" required value="{{ old('time_in', '08:00') }}" class="{{ $fld }}">
                            @error('time_in', 'correction') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-700">Time out</span>
                            <input type="time" name="time_out" required value="{{ old('time_out', '17:00') }}" class="{{ $fld }}">
                            @error('time_out', 'correction') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="col-span-2 block">
                            <span class="text-xs font-semibold text-slate-700">Reason</span>
                            <textarea name="reason" rows="3" required maxlength="500" class="{{ $fld }}">{{ old('reason') }}</textarea>
                            @error('reason', 'correction') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancel</button>
                        <button class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Send request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if (session('status'))
        <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if (($corrections ?? collect())->isNotEmpty())
        <div class="mt-6 rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs text-slate-600">
            <p class="font-semibold text-slate-700">Your correction requests</p>
            @foreach ($corrections as $c)
                <p class="mt-1">{{ $c->log_date->format('M j') }} —
                    <span class="font-semibold {{ $c->status === 'approved' ? 'text-emerald-600' : ($c->status === 'rejected' ? 'text-rose-600' : 'text-amber-600') }}">{{ ucfirst($c->status) }}</span>
                    @if ($c->response) · “{{ $c->response }}” @endif
                </p>
            @endforeach
        </div>
    @endif

    {{-- Stat cards --}}
    <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <div class="flex items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <p class="text-xs text-slate-500">{{ $stat['label'] }}</p>
                    <p class="mt-2 text-2xl font-medium text-slate-900">{{ $stat['value'] }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">{{ $stat['note'] }}</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $stat['tone'] }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                        <path d="{{ $icons[$stat['icon']] }}" />
                    </svg>
                </span>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-[1fr_340px]">

        {{-- Attendance log --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="flex items-start justify-between border-b border-slate-100 p-6">
                <div>
                    <h2 class="text-lg text-slate-900">Attendance log</h2>
                </div>
                {{-- CSC Form 48 (Daily Time Record): preview first, then export the verified entries --}}
                <form method="GET" action="{{ route('student.attendance.dtr.preview') }}" class="flex items-center gap-2">
                    <input type="month" name="month" value="{{ now()->format('Y-m') }}" max="{{ now()->format('Y-m') }}" required
                           class="rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-600 focus:border-blue-500 focus:outline-none">
                    <button class="rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white shadow-md shadow-blue-600/25 transition hover:bg-blue-700">
                        Preview &amp; export DTR
                    </button>
                </form>
            </header>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left">
                    <thead class="bg-slate-50/70">
                        <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            <th class="px-6 py-3.5">Date</th>
                            <th class="px-6 py-3.5">Time in</th>
                            <th class="px-6 py-3.5">Time out</th>
                            <th class="px-6 py-3.5">Hours</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5">Supervisor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($logs as $log)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-6 py-4 text-sm font-semibold text-slate-900">{{ $log['date'] }}</td>
                                <td class="px-6 py-4 text-sm text-slate-600">{{ $log['in'] }}</td>
                                <td class="px-6 py-4 text-sm text-slate-600">{{ $log['out'] }}</td>
                                <td class="px-6 py-4 text-sm text-slate-600">{{ $log['hours'] }}</td>
                                <td class="px-6 py-4">
                                    <span class="rounded-full px-3 py-1 text-[11px] font-semibold {{ $statusStyles[$log['status']] }}">{{ $log['status'] }}</span>
                                </td>
                                <td class="px-6 py-4 text-xs {{ $log['verified'] ? 'font-medium text-emerald-600' : 'text-slate-400' }}">
                                    {{ $log['verified'] ? 'Verified' : 'Awaiting' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="space-y-6 self-start">

            {{-- Clock in / out --}}
            <section x-data="attendanceClock" class="rounded-2xl bg-slate-900 p-6 text-white shadow-xl shadow-slate-900/20">
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-300">Today &middot; {{ now()->format('D, M d') }}</p>
                <p class="mt-4 text-2xl font-semibold tabular-nums" x-text="now">--:--</p>

                <p class="mt-2 text-sm" :class="on ? 'text-emerald-400' : 'text-slate-400'">
                    <span x-show="!on && !inAt">You have not clocked in yet.</span>
                    <span x-show="on" x-cloak>Clocked in at <span x-text="inAt"></span></span>
                    <span x-show="!on && inAt" x-cloak>Clocked out at <span x-text="outAt"></span></span>
                </p>

                @if ($clock['notStarted'])
                    <p class="mt-3 rounded-lg bg-amber-400/10 px-3 py-2 text-xs text-amber-200">{{ $clock['notStarted'] }}</p>
                @elseif ($clock['closed'])
                    <p class="mt-3 rounded-lg bg-amber-400/10 px-3 py-2 text-xs text-amber-200">
                        Today is {{ $clock['closed'] }}, so attendance is closed.
                        @if (! $restBlocked) If you are behind schedule you can ask your supervisor to approve rest-day work (below). @endif
                    </p>
                @endif

                <button type="button" @click="toggle()" @disabled($clock['closed'] || $clock['notStarted'])
                        :class="on ? 'bg-rose-500 hover:bg-rose-600 shadow-rose-500/30' : 'bg-blue-600 hover:bg-blue-700 shadow-blue-600/30'"
                        class="mt-6 w-full rounded-xl px-5 py-3.5 text-sm font-semibold text-white shadow-lg transition disabled:cursor-not-allowed disabled:opacity-40">
                    <span x-text="on ? 'Clock out' : 'Clock in'">Clock in</span>
                </button>

                @if (auth()->user()->student?->company)
                    <p class="mt-3 text-center text-[11px] text-slate-500">Host company: {{ auth()->user()->student->company->name }}</p>
                @endif
            </section>

            {{-- Rest-day work: weekends and holidays are closed unless the supervisor approves an intern who is behind --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg text-slate-900">Work on a rest day</h2>

                @if ($errors->hasBag('rest'))
                    <p class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ $errors->getBag('rest')->first() }}</p>
                @endif

                @if ($restBlocked)
                    <p class="mt-3 text-xs text-slate-500">{{ $restBlocked }}</p>
                @else
                    <p class="mt-3 text-xs text-amber-700">Your forecast shows you are behind, so you may ask your supervisor to let you work an extra day.</p>
                    <form method="POST" action="{{ route('student.restdays.store') }}" class="mt-3 space-y-3">
                        @csrf
                        <input type="date" name="work_date" required min="{{ today()->toDateString() }}" max="{{ $restMax }}" value="{{ old('work_date') }}"
                               class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <textarea name="reason" rows="2" required maxlength="300" placeholder="Why do you need this day?"
                                  class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">{{ old('reason') }}</textarea>
                        <button class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Ask my supervisor</button>
                    </form>
                @endif

                @if ($restDays->isNotEmpty())
                    <ul class="mt-4 space-y-2 border-t border-slate-100 pt-4">
                        @foreach ($restDays as $r)
                            <li class="flex items-center justify-between gap-2 text-xs">
                                <span class="text-slate-700">{{ $r->work_date->format('D, M j') }}
                                    <span class="font-semibold {{ $r->status === 'approved' ? 'text-emerald-600' : ($r->status === 'declined' ? 'text-rose-600' : 'text-amber-600') }}">{{ ucfirst($r->status) }}</span>
                                    @if ($r->response) <span class="text-slate-400">&middot; &ldquo;{{ $r->response }}&rdquo;</span> @endif
                                </span>
                                @if ($r->status === 'pending')
                                    <form method="POST" action="{{ route('student.restdays.destroy', $r) }}">@csrf @method('DELETE')
                                        <button class="text-[11px] font-semibold text-slate-400 hover:text-rose-600">Withdraw</button></form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- This week --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg text-slate-900">This week</h2>

                <div class="mt-5 flex h-32 items-end justify-between gap-3">
                    @foreach ($week as $d)
                        <div class="flex flex-1 flex-col items-center gap-2">
                            <div class="flex h-24 w-full items-end rounded-lg bg-slate-100">
                                <div class="w-full rounded-lg {{ $d['hours'] ? 'bg-blue-600' : 'bg-transparent' }}"
                                     style="height: {{ ($d['hours'] / 8) * 100 }}%"></div>
                            </div>
                            <span class="text-[11px] text-slate-400">{{ $d['day'] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        </aside>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('attendanceClock', () => ({
                on: @json($clock['on']),
                inAt: @json($clock['inAt']),
                outAt: @json($clock['outAt']),
                busy: false,
                closed: @json((bool) ($clock['closed'] || $clock['notStarted'])),
                now: '',
                init() {
                    this.tick();
                    setInterval(() => this.tick(), 1000);
                },
                tick() {
                    this.now = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                },
                toggle() {
                    if (this.busy || this.closed) return;
                    this.busy = true;
                    fetch(@js(route('student.attendance.clock')), {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) },
                    }).then(async r => {
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok) throw new Error(j.message || 'Could not record your time.');
                        this.on = j.on; this.inAt = j.inAt; this.outAt = j.outAt;
                        // show the new row in the table
                        setTimeout(() => location.reload(), 600);
                    }).catch(e => alert(e.message)).finally(() => { this.busy = false; });
                },
            }));
        });
    </script>
</x-layouts.app>
@php
    $tabs = ['all' => 'All', 'ready' => 'Ready to complete', 'pending' => 'Not yet ready', 'completed' => 'Completed'];
@endphp

<x-layouts.app title="Completion">
    <div>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-medium tracking-tight text-slate-900">Completion and clearance</h1>
            </div>
        </div>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
        @endif

        {{-- Where everyone stands --}}
        <div class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ([
                ['all', 'All students', $counts['all'], 'bg-slate-50 text-slate-600', 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0z'],
                ['ready', 'Ready to complete', $counts['ready'], 'bg-blue-50 text-blue-600', 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['pending', 'Not yet ready', $counts['pending'], 'bg-amber-50 text-amber-600', 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['completed', 'Completed', $counts['completed'], 'bg-emerald-50 text-emerald-600', 'M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342'],
            ] as [$key, $label, $n, $tone, $icon])
                <a href="{{ route('completion.index', array_filter(['show' => $key === 'all' ? null : $key, 'q' => $q])) }}"
                   class="flex items-center gap-4 rounded-2xl border bg-white p-5 shadow-sm transition hover:border-slate-300 {{ $filter === $key ? 'border-blue-500 ring-2 ring-blue-500/15' : 'border-slate-200' }}">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $tone }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icon }}" /></svg>
                    </span>
                    <span>
                        <span class="block text-2xl font-medium leading-none text-slate-900">{{ $n }}</span>
                        <span class="mt-1 block text-xs text-slate-500">{{ $label }}</span>
                    </span>
                </a>
            @endforeach
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg text-slate-900">{{ $tabs[$filter] }}</h2>
            <form method="GET" class="relative">
                @if ($filter !== 'all') <input type="hidden" name="show" value="{{ $filter }}"> @endif
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                <input type="search" name="q" value="{{ $q }}" placeholder="Search student" aria-label="Search student"
                       class="w-64 rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-4 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
            </form>
        </div>

        <section class="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left">
                    <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-6 py-4">Student</th>
                            <th class="px-6 py-4">Hours</th>
                            <th class="px-6 py-4">Requirements</th>
                            <th class="px-6 py-4">Evaluation</th>
                            <th class="px-6 py-4 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($rows as $r)
                            @php
                                $s    = $r['student'];
                                $need = max(1, (int) $s->required_hours);
                                $pct  = (int) min(100, round($s->rendered_hours / $need * 100));
                                $met  = collect($r['checks'])->where('ok', true)->count();
                            @endphp
                            <tr class="transition hover:bg-slate-50/60">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 text-xs font-bold text-blue-700">{{ $s->initials }}</span>
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-slate-800">{{ $s->full_name }}</p>
                                            <p class="truncate text-[11px] text-slate-400">{{ $s->program?->code ?? '—' }} </p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-6 py-4">
                                    <div class="w-36">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="font-semibold {{ $r['checks']['hours']['ok'] ? 'text-emerald-600' : 'text-slate-700' }}">{{ $s->rendered_hours }} <span class="font-normal text-slate-400">/ {{ $s->required_hours }}</span></span>
                                            
                                        </div>
                                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full {{ $r['checks']['hours']['ok'] ? 'bg-emerald-500' : 'bg-blue-500' }}" style="width: {{ $pct }}%"></div>
                                        </div>
                                    </div>
                                </td>

                                @foreach (['requirements', 'evaluation'] as $k)
                                    @php $c = $r['checks'][$k]; @endphp
                                    <td class="px-6 py-4">
                                        <div title="{{ $c['detail'] }}" aria-label="{{ ($c['ok'] ? 'Met: ' : 'Open: ') . $c['detail'] }}">
                                            @if ($c['ok'])
                                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/></svg>
                                            @else
                                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .199.079.39.22.53l3 3a.75.75 0 101.06-1.06l-2.78-2.78V5z" clip-rule="evenodd"/></svg>
                                            @endif
                                                                                    </div>
                                    </td>
                                @endforeach

                                <td class="px-6 py-4 text-right">
                                    @if ($r['completed'])
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700" title="{{ $s->completed_at->format('M j, Y') }}">Completed</span>
                                        @if ($canManage)
                                            <form method="POST" action="{{ route('completion.reopen', $s) }}" class="mt-1" onsubmit="return confirm('Reopen this completed record?')">
                                                @csrf @method('PATCH')
                                                <button class="text-[11px] text-slate-400 hover:text-slate-600">Reopen</button>
                                            </form>
                                        @endif
                                    @elseif ($r['ready'] && $canManage)
                                        <form method="POST" action="{{ route('completion.complete', $s) }}" onsubmit="return confirm('Record {{ addslashes($s->full_name) }}\'s OJT as completed?')">
                                            @csrf
                                            <button class="rounded-lg bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm shadow-blue-600/20 hover:bg-blue-700">Mark completed</button>
                                        </form>
                                    @elseif ($r['ready'])
                                        <span class="rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700">Ready</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-500" title="{{ $met }} of 3 checks met">{{ $met }}/3</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-14 text-center text-sm text-slate-400">No students match.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.app>

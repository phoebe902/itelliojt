@php
    $field = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20';
    $badge = [
        'login' => 'bg-blue-50 text-blue-700', 'logout' => 'bg-slate-100 text-slate-600', 'create' => 'bg-emerald-50 text-emerald-700',
        'update' => 'bg-amber-50 text-amber-700', 'delete' => 'bg-rose-50 text-rose-700', 'review' => 'bg-violet-50 text-violet-700',
        'attendance' => 'bg-sky-50 text-sky-700', 'evaluation' => 'bg-indigo-50 text-indigo-700', 'approval' => 'bg-emerald-50 text-emerald-700', 'security' => 'bg-rose-50 text-rose-700',
    ];
@endphp

<x-layouts.app title="Audit trail">
    <div>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Administration</p>
                <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Audit trail</h1>
            </div>

            <a href="{{ route('admin.audit.export', $filters) }}"
               class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                Download CSV
            </a>
        </div>

        <form method="GET" class="mt-8 flex flex-wrap items-end gap-3">
            <div>
                <label class="text-[11px] font-semibold text-slate-500">Search</label>
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="User or action" class="{{ $field }} mt-1 block w-56">
            </div>
            <div>
                <label class="text-[11px] font-semibold text-slate-500">Event</label>
                <select name="event" class="{{ $field }} mt-1 block">
                    <option value="">All events</option>
                    @foreach ($events as $e)
                        <option value="{{ $e }}" @selected(($filters['event'] ?? '') === $e)>{{ ucfirst($e) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-[11px] font-semibold text-slate-500">From</label>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="{{ $field }} mt-1 block">
            </div>
            <div>
                <label class="text-[11px] font-semibold text-slate-500">To</label>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="{{ $field }} mt-1 block">
            </div>
            <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Filter</button>
            @if (array_filter($filters))
                <a href="{{ route('admin.audit.index') }}" class="px-2 py-2 text-sm text-slate-500 hover:text-slate-700">Clear</a>
            @endif
        </form>

        <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-6 py-4">When</th>
                            <th class="px-6 py-4">User</th>
                            <th class="px-6 py-4">Event</th>
                            <th class="px-6 py-4">What happened</th>
                            <th class="px-6 py-4">Record</th>
                            <th class="px-6 py-4">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($logs as $l)
                            <tr>
                                <td class="whitespace-nowrap px-6 py-3 text-xs text-slate-500" title="{{ $l->created_at->format('M j, Y g:i:s A') }}">{{ $l->created_at->format('M j, g:i A') }}</td>
                                <td class="px-6 py-3">
                                    <p class="font-medium text-slate-800">{{ $l->user_name ?? 'Unknown' }}</p>
                                    <p class="text-[11px] text-slate-400">{{ str_replace('_', ' ', $l->role ?? '') }}</p>
                                </td>
                                <td class="px-6 py-3"><span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $badge[$l->event] ?? 'bg-slate-100 text-slate-600' }}">{{ ucfirst($l->event) }}</span></td>
                                <td class="px-6 py-3 text-slate-700">
                                    {{ $l->description }}
                                    @if ($l->details)
                                        <span class="text-[11px] text-slate-400">({{ collect($l->details)->map(fn ($v, $k) => $k . ': ' . (is_bool($v) ? ($v ? 'yes' : 'no') : $v))->implode(', ') }})</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-3 text-xs text-slate-500">{{ $l->subject_type ? $l->subject_type . ' #' . $l->subject_id : '—' }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-xs text-slate-400">{{ $l->ip }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-12 text-center text-sm text-slate-400">No activity recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($logs->hasPages())
                <div class="border-t border-slate-100 px-6 py-4">{{ $logs->links() }}</div>
            @endif
        </section>
    </div>
</x-layouts.app>

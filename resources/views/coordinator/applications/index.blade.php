<x-layouts.app title="Applications">
    <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Placement</p>
    <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Internship applications</h1>

    <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">
        @foreach ([['All', $total, ''], ...collect($statuses)->map(fn ($l, $k) => [$l, $counts[$k] ?? 0, $k])->values()->all()] as [$label, $n, $key])
            <a href="{{ route('applications.index', array_filter(['status' => $key, 'q' => $q])) }}"
               class="rounded-2xl border bg-white p-5 shadow-sm transition hover:bg-slate-50 {{ $status === $key ? 'border-blue-400 ring-1 ring-blue-200' : 'border-slate-200' }}">
                <p class="text-xs text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-medium text-slate-900">{{ $n }}</p>
            </a>
        @endforeach
    </div>

    <section class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <form method="GET" class="flex flex-wrap items-center gap-3 p-5">
            <input type="search" name="q" value="{{ $q }}" placeholder="Search student, student no. or company"
                   class="w-full flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-sm md:min-w-[18rem]">
            <select name="status" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                <option value="">All statuses</option>
                @foreach ($statuses as $k => $l)
                    <option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>
                @endforeach
            </select>
            <button class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Apply</button>
            @if ($q !== '' || $status !== '')
                <a href="{{ route('applications.index') }}" class="text-sm text-slate-500 hover:text-slate-700">Reset</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left">
                <thead class="border-y border-slate-100 bg-slate-50/70">
                    <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <th class="px-6 py-3.5">Student</th>
                        <th class="px-6 py-3.5">Company</th>
                        <th class="px-6 py-3.5">Submitted</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Documents</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($apps as $a)
                        @php $tone = ['pending' => 'bg-amber-50 text-amber-700', 'approved' => 'bg-emerald-50 text-emerald-700', 'declined' => 'bg-rose-50 text-rose-700'][$a->status] ?? 'bg-slate-100 text-slate-600'; @endphp
                        <tr>
                            <td class="px-6 py-4">
                                <p class="font-semibold text-slate-900">{{ $a->student?->full_name }}</p>
                                <p class="text-[11px] text-slate-400">{{ $a->student?->student_number }} · {{ $a->student?->program?->name ?? '—' }}</p>
                            </td>
                            <td class="px-6 py-4 text-slate-600">{{ $a->company?->name ?? '—' }}</td>
                            <td class="px-6 py-4 text-xs text-slate-500">{{ $a->created_at->format('M j, Y g:i A') }}</td>
                            <td class="px-6 py-4">
                                <span class="rounded-full px-3 py-1 text-[11px] font-medium {{ $tone }}">{{ $statuses[$a->status] ?? ucfirst($a->status) }}</span>
                                @if ($a->decided_at)
                                    <p class="mt-1 text-[11px] text-slate-400">{{ $a->decided_at->format('M j, Y') }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-xs">
                                @forelse ($a->files as $f)
                                    <a href="{{ $f['url'] }}" target="_blank" rel="noopener" class="block font-medium text-blue-600 hover:underline">{{ $f['label'] }}</a>
                                @empty
                                    <span class="text-slate-400">None</span>
                                @endforelse
                                @if ($a->message)
                                    <p class="mt-1 max-w-xs text-slate-400" title="{{ $a->message }}">“{{ \Illuminate\Support\Str::limit($a->message, 60) }}”</p>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-14 text-center text-sm text-slate-400">{{ $q !== '' || $status !== '' ? 'No applications match these filters.' : 'No applications yet.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($apps->hasPages())
            <div class="border-t border-slate-100 px-6 py-4">{{ $apps->links() }}</div>
        @endif
    </section>
</x-layouts.app>

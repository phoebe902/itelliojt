<x-layouts.app title="College partner companies">

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">{{ $college->name }}</p>
            <h1 class="mt-2 text-4xl font-normal tracking-tight text-slate-900">Partner companies</h1>
        </div>
        <form method="GET" class="flex gap-2">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search company, industry or city"
                   class="w-64 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        </form>
    </div>

    @if (session('status')) <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div> @endif
    @if (session('error')) <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div> @endif

    <p class="mt-6 text-xs text-slate-500">{{ $companies->where('is_partner', true)->count() }} of {{ $companies->count() }} companies are partners of {{ $college->code }}.</p>

    <div class="mt-3 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3 font-semibold">Company</th>
                    <th class="px-4 py-3 font-semibold">Industry / city</th>
                    <th class="px-4 py-3 font-semibold">Also serves</th>
                    <th class="px-4 py-3 font-semibold">{{ $college->code }} interns</th>
                    <th class="px-4 py-3 text-right font-semibold">Partner</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($companies as $c)
                    <tr>
                        <td class="px-5 py-3 font-medium text-slate-900">{{ $c->name }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ collect([$c->industry, $c->city])->filter()->implode(' · ') ?: '—' }}</td>
                        <td class="px-4 py-3">
                            @foreach ($c->colleges->where('id', '!=', $college->id) as $o)
                                <span class="mr-1 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500">{{ $o->code }}</span>
                            @endforeach
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $c->placed }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('college.companies.toggle', $c) }}">
                                @csrf
                                @if ($c->is_partner)
                                    <button class="rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">✓ Partner</button>
                                @else
                                    <button class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Add</button>
                                @endif
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-400">No companies match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>

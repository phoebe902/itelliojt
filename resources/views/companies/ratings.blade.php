<x-layouts.app title="{{ $company->name }} ratings">
    <div>
        <a href="{{ route('companies.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">&larr; Companies</a>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">{{ $company->name }}</h1>
        <p class="mt-1 text-sm text-slate-500">What interns said about their placement. Comments are shown without names.</p>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs text-slate-500">Average rating</p>
            <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $average === null ? '—' : '★ ' . number_format($average, 1) }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ $ratings->count() }} {{ \Illuminate\Support\Str::plural('rating', $ratings->count()) }}</p>

            <div class="mt-5 space-y-2">
                @foreach ($counts as $stars => $n)
                    <div class="flex items-center gap-3 text-xs text-slate-500">
                        <span class="w-6">{{ $stars }} ★</span>
                        <span class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                            <span class="block h-full rounded-full bg-amber-400" style="width: {{ $ratings->count() ? round($n / $ratings->count() * 100) : 0 }}%"></span>
                        </span>
                        <span class="w-6 text-right">{{ $n }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
            <header class="border-b border-slate-100 p-6"><h2 class="text-lg text-slate-900">Comments</h2></header>
            <ul class="divide-y divide-slate-100">
                @forelse ($ratings->filter(fn ($r) => filled($r->comment)) as $r)
                    <li class="p-6">
                        <p class="text-sm font-semibold text-amber-500">{{ str_repeat('★', $r->score) }}<span class="text-slate-200">{{ str_repeat('★', 5 - $r->score) }}</span></p>
                        <p class="mt-1 text-sm text-slate-700">{{ $r->comment }}</p>
                        <p class="mt-1 text-[11px] text-slate-400">{{ $r->batch ? $r->batch . ' batch' : $r->updated_at->format('M j, Y') }}</p>
                    </li>
                @empty
                    <li class="p-10 text-center text-sm text-slate-400">No comments yet.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.app>

@php $field = 'mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20'; @endphp

<x-layouts.app title="Holidays">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">System</p>
            <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Holidays</h1>
        </div>

        <nav class="flex items-center gap-2">
            <a href="{{ route('admin.holidays.index', ['year' => $year - 1]) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">&larr; {{ $year - 1 }}</a>
            <span class="px-2 text-sm font-semibold text-slate-800">{{ $year }}</span>
            <a href="{{ route('admin.holidays.index', ['year' => $year + 1]) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">{{ $year + 1 }} &rarr;</a>
        </nav>
    </div>

    @if (session('status'))
        <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-[1fr_340px]">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="flex items-center justify-between border-b border-slate-100 p-6">
                <h2 class="text-lg text-slate-900">{{ $year }} holidays <span class="text-sm text-slate-400">({{ $holidays->count() }})</span></h2>
                <form method="POST" action="{{ route('admin.holidays.seed') }}">
                    @csrf <input type="hidden" name="year" value="{{ $year }}">
                    <button class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Add standard holidays</button>
                </form>
            </header>

            <table class="w-full text-left">
                <tbody class="divide-y divide-slate-100">
                    @forelse ($holidays as $h)
                        <tr>
                            <td class="px-6 py-3.5 text-sm font-semibold text-slate-900">{{ $h->date->format('D, M j') }}</td>
                            <td class="px-6 py-3.5 text-sm text-slate-700">{{ $h->name }}</td>
                            <td class="px-6 py-3.5 text-xs text-slate-400">{{ $types[$h->type] ?? $h->type }}</td>
                            <td class="px-6 py-3.5 text-right">
                                <form method="POST" action="{{ route('admin.holidays.destroy', $h) }}" onsubmit="return confirm('Remove {{ addslashes($h->name) }}?')">
                                    @csrf @method('DELETE')
                                    <button class="text-xs font-semibold text-rose-600 hover:underline">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="px-6 py-12 text-center text-sm text-slate-400">No holidays for {{ $year }} yet. Use &ldquo;Add standard holidays&rdquo;.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <aside class="self-start rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg text-slate-900">Add a holiday</h2>
            <form method="POST" action="{{ route('admin.holidays.store') }}" class="mt-4 space-y-4">
                @csrf
                <label class="block"><span class="text-xs font-semibold text-slate-700">Date</span>
                    <input type="date" name="date" required value="{{ old('date') }}" class="{{ $field }}">
                    @error('date') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror</label>
                <label class="block"><span class="text-xs font-semibold text-slate-700">Name</span>
                    <input type="text" name="name" required maxlength="120" value="{{ old('name') }}" class="{{ $field }}">
                    @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror</label>
                <label class="block"><span class="text-xs font-semibold text-slate-700">Type</span>
                    <select name="type" class="{{ $field }}">
                        @foreach ($types as $key => $label) <option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option> @endforeach
                    </select></label>
                <button class="w-full rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Add holiday</button>
            </form>
        </aside>
    </div>
</x-layouts.app>

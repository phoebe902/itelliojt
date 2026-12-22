<x-layouts.app title="Backups">
    <div>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Administration</p>
                <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Backup and restore</h1>
            </div>
            <form method="POST" action="{{ route('admin.backups.store') }}">
                @csrf
                <button class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 hover:bg-blue-700">Back up now</button>
            </form>
        </div>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
        @endif
        @error('confirm')
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</div>
        @enderror

        <section class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full text-left">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    <tr><th class="px-6 py-4">Backup</th><th class="px-6 py-4">Created</th><th class="px-6 py-4">Size</th><th class="px-6 py-4 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($backups as $b)
                        <tr x-data="{ open: false }">
                            <td class="px-6 py-4 font-mono text-xs text-slate-700">{{ $b['name'] }}</td>
                            <td class="px-6 py-4 text-xs text-slate-500">{{ $b['at']->format('M j, Y g:i A') }}</td>
                            <td class="px-6 py-4 text-xs text-slate-500">{{ number_format($b['size'] / 1024, 0) }} KB</td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex flex-wrap items-center justify-end gap-3 text-xs font-semibold">
                                    <a href="{{ route('admin.backups.download', $b['name']) }}" class="text-blue-600 hover:text-blue-700">Download</a>
                                    <button type="button" @click="open = !open" class="text-amber-600 hover:text-amber-700">Restore</button>
                                    <form method="POST" action="{{ route('admin.backups.destroy', $b['name']) }}" onsubmit="return confirm('Delete this backup file?')">
                                        @csrf @method('DELETE')
                                        <button class="text-slate-400 hover:text-rose-600">Delete</button>
                                    </form>
                                </div>
                                <form x-cloak x-show="open" method="POST" action="{{ route('admin.backups.restore', $b['name']) }}" class="mt-3 flex flex-wrap items-center justify-end gap-2">
                                    @csrf
                                    <span class="text-[11px] text-rose-600">Replaces all current data. Type RESTORE:</span>
                                    <input name="confirm" autocomplete="off" class="w-28 rounded-lg border border-slate-200 px-2 py-1.5 text-xs">
                                    <button class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700">Restore</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-12 text-center text-sm text-slate-400">No backups yet. Click “Back up now”.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
</x-layouts.app>

@php
    $field = 'mt-1 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20';
@endphp

<x-layouts.app title="Risk indicators">
    <div class="max-w-3xl">
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Early intervention</p>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Risk indicator settings</h1>
        <p class="mt-1 text-sm text-slate-500">Decide when an intern counts as medium or high risk, and which signals count towards the concern score.</p>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <div class="mt-6 flex justify-end gap-4 text-xs font-semibold">
            <button type="button" @click="$dispatch('settings-toggle', true)" class="text-blue-600 hover:underline">Expand all</button>
            <button type="button" @click="$dispatch('settings-toggle', false)" class="text-blue-600 hover:underline">Collapse all</button>
        </div>

        <form method="POST" action="{{ route('admin.settings.test-email') }}" data-confirm="Send a test email to {{ auth()->user()->email }}?">
                    @csrf
                    <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Send me a test email</button>
                </form>
    </div>
</x-layouts.app>

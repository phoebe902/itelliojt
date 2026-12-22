@php $in = 'mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20'; @endphp
<x-layouts.app title="Change password">
    <div class="max-w-lg">
        <h1 class="text-2xl font-medium tracking-tight text-slate-900">Account</h1>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('account.password.update') }}" class="mt-8 space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf @method('PUT')
            <h2 class="text-base font-medium text-slate-900">Change password</h2>
            <label class="block">
                <span class="text-xs font-semibold text-slate-700">Current password</span>
                <input type="password" name="current_password" required autocomplete="current-password" class="{{ $in }}">
                @error('current_password') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="text-xs font-semibold text-slate-700">New password</span>
                <input type="password" name="password" required autocomplete="new-password" class="{{ $in }}">
                @error('password') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="text-xs font-semibold text-slate-700">Confirm new password</span>
                <input type="password" name="password_confirmation" required autocomplete="new-password" class="{{ $in }}">
            </label>
            <button class="rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 hover:bg-blue-700">Update password</button>
        </form>

        <form method="POST" action="{{ route('account.email.update') }}" class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf @method('PUT')
            <h2 class="text-base font-medium text-slate-900">Email reminders</h2>
            <label class="mt-4 flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="email_reminders" value="1" @checked(auth()->user()->email_reminders) class="h-4 w-4 rounded border-slate-300 text-blue-600">
                Daily email when something is due
            </label>
            <button class="mt-4 rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Save</button>
        </form>
    </div>
</x-layouts.app>

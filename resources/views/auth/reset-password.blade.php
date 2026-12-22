<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset password | IntelliOJT</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50/70 px-5 font-sans text-slate-800 antialiased">
    @php $in = 'mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20'; @endphp
    <main class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <a href="{{ route('login') }}" class="mb-6 flex items-center gap-2.5 text-sm font-semibold text-slate-900"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600"><svg class="h-4 w-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 17l5-5 3 3 6-7" /><path d="M14 8h5v5" /></svg></span>IntelliOJT</a>
        <h1 class="text-2xl text-slate-900">Choose a new password</h1>

        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label class="block">
                <span class="text-xs font-semibold text-slate-700">Email</span>
                <input type="email" name="email" value="{{ old('email', $email) }}" required class="{{ $in }}">
                @error('email') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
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
            <button class="w-full rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 hover:bg-blue-700">Change password</button>
        </form>
    </main>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot password | IntelliOJT</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50/70 px-5 font-sans text-slate-800 antialiased">
    <main class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <a href="{{ route('login') }}" class="mb-6 flex items-center gap-2.5 text-sm font-semibold text-slate-900"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600"><svg class="h-4 w-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 17l5-5 3 3 6-7" /><path d="M14 8h5v5" /></svg></span>IntelliOJT</a>
        <h1 class="text-2xl text-slate-900">Forgot your password?</h1>

        @if (session('status'))
            <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
            @csrf
            <label class="block">
                <span class="text-xs font-semibold text-slate-700">Email</span>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                @error('email') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
            <button class="w-full rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 hover:bg-blue-700">Send reset link</button>
            <p class="text-center text-sm"><a href="{{ route('login') }}" class="font-semibold text-blue-600 hover:text-blue-700">Back to sign in</a></p>
        </form>
    </main>
</body>
</html>

@php
    $roles = $roles ?? \App\Enums\UserRole::cases();

    $input       = 'w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3.5 text-sm text-slate-800 placeholder-slate-400 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20';
    $label       = 'mb-1.5 block text-xs font-semibold text-slate-700';
    $registerUrl = Route::has('register') ? route('register') : '#';
    $forgotUrl   = Route::has('password.request') ? route('password.request') : '#';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · IntelliOJT</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none !important}</style>
</head>
<body class="bg-white font-sans text-slate-900 antialiased">
<div class="grid min-h-screen lg:grid-cols-2">

    <x-auth.brand-panel />

    {{-- ============ Form panel ============ --}}
    <main class="flex min-h-screen flex-col bg-slate-50/70 px-6 sm:px-12">
        <div class="mx-auto flex w-full max-w-[30rem] flex-1 items-center py-12"
             x-data="{
                 role: @js(old('role', 'student')),
                 showPassword: false,
                 submitting: false
             }">
            <div class="w-full">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 shadow-lg shadow-blue-900/20">
                        <svg class="h-5 w-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 17l5-5 3 3 6-7" /><path d="M14 8h5v5" /></svg>
                    </div>
                    <p class="text-lg font-semibold">IntelliOJT</p>
                </div>

                <h1 class="text-[40px] font-normal leading-tight tracking-tight text-slate-900">Sign in</h1>
                <p class="mt-2 text-sm text-slate-500">Welcome back. Choose your role and sign in to continue.</p>

                @if (session('status'))
                    <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('unverified_email'))
                    <form method="POST" action="{{ route('verification.resend') }}" class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        @csrf
                        <input type="hidden" name="email" value="{{ session('unverified_email') }}">
                        Did not get the email?
                        <button class="font-semibold underline hover:text-amber-900">Send the verification link again</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8" @submit="submitting = true">
                    @csrf

                    {{-- Role picker --}}
                    <fieldset>
                        <legend class="{{ $label }}">Sign in as</legend>

                        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @foreach ($roles as $role)
                                <label class="cursor-pointer">
                                    <input type="radio" name="role" value="{{ $role->value }}" x-model="role" class="peer sr-only">
                                    <span class="flex h-full flex-col items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2 py-3 text-center text-[11px] font-semibold leading-tight text-slate-600 transition
                                                 hover:border-slate-300 hover:bg-slate-50
                                                 peer-checked:border-blue-600 peer-checked:bg-blue-50 peer-checked:text-blue-700 peer-checked:ring-2 peer-checked:ring-blue-600/20
                                                 peer-focus-visible:ring-2 peer-focus-visible:ring-blue-600 peer-focus-visible:ring-offset-2">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $role->icon() }}" /></svg>
                                        {{ $role->label() }}
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        @error('role') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </fieldset>

                    {{-- Username or email --}}
                    <div>
                        <label for="login" class="{{ $label }}">Username or email</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.1a7.5 7.5 0 0115 0" /></svg>
                            <input id="login" name="login" value="{{ old('login') }}" autocomplete="username" required autofocus class="{{ $input }} pl-11">
                        </div>
                        @error('login') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- Password --}}
                    <div>
                        <label for="password" class="{{ $label }} flex items-center justify-between">
                            Password
                            <button type="button" @click="showPassword = !showPassword"
                                    class="text-[11px] font-medium text-blue-600 hover:text-blue-700" x-text="showPassword ? 'Hide' : 'Show'">Show</button>
                        </label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" /></svg>
                            <input id="password" :type="showPassword ? 'text' : 'password'" name="password" autocomplete="current-password" required class="{{ $input }} pl-11">
                        </div>
                        @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="flex cursor-pointer items-center gap-2 text-xs text-slate-500">
                            <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            Keep me signed in
                        </label>
                        <a href="{{ $forgotUrl }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Forgot password?</a>
                    </div>

                    <button :disabled="submitting" class="flex w-full items-center justify-center gap-3 rounded-xl bg-gradient-to-r from-blue-600 to-blue-700 px-5 py-4 text-sm font-semibold text-white shadow-lg shadow-blue-600/30 transition hover:from-blue-700 hover:to-blue-800 disabled:cursor-not-allowed disabled:opacity-70">
                        <span x-text="submitting ? 'Signing in…' : 'Sign in'">Sign in</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                    </button>

                    <p class="border-t border-slate-100 pt-5 text-center text-sm text-slate-500">
                        No account yet?
                        <a href="{{ $registerUrl }}" class="font-semibold text-blue-600 hover:text-blue-700">Create one</a>
                    </p>
                </form>
            </div>
        </div>

        <footer class="pb-6 text-center text-[11px] text-slate-400">
            <a href="{{ route('privacy') }}" class="hover:text-slate-600">Data privacy</a>
        </footer>
    </main>
</div>
</body>
</html>
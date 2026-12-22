@php
    $field = 'mt-1 w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 transition focus:bg-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20';
    $loginUrl = Route::has('login') ? route('login') : '#';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign up · IntelliOJT</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none !important}</style>
</head>
<body class="bg-slate-50/70 font-sans text-slate-900 antialiased">
<div class="grid min-h-screen lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">

    <x-auth.brand-panel />

    {{-- Form --}}
    <main class="flex items-start justify-center px-6 py-12 lg:items-center">
        <div class="w-full max-w-2xl"
             x-data="{
                 role: @js(old('role', 'student')), approval: @js($approvalRoles), showPassword: false, submitting: false,
                 pw: '', pw2: '',
                 get checks() { return [
                     { ok: this.pw.length >= 8, label: 'At least 8 characters' },
                     { ok: /[A-Za-z]/.test(this.pw), label: 'A letter' },
                     { ok: /[0-9]/.test(this.pw), label: 'A number' },
                 ]; },
                 get strength() { return this.checks.filter(c => c.ok).length + (this.pw.length >= 12 ? 1 : 0); },
                 get strengthLabel() { return ['', 'Weak', 'Fair', 'Good', 'Strong'][this.strength]; },
                 get strengthBar() { return ['bg-slate-200', 'bg-rose-500', 'bg-amber-400', 'bg-emerald-400', 'bg-emerald-600'][this.strength]; },
             }">

            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 shadow-lg shadow-blue-900/20">
                    <svg class="h-5 w-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 17l5-5 3 3 6-7" /><path d="M14 8h5v5" /></svg>
                </div>
                <p class="text-lg font-semibold">IntelliOJT</p>
            </div>

            <h1 class="text-4xl font-normal tracking-tight text-slate-900">Create account</h1>
            <p class="mt-2 text-sm text-slate-500">Join IntelliOJT in a minute. Pick your role first and we will ask only what you need.</p>

            @if ($errors->any())
                <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <ul class="list-disc space-y-0.5 pl-5 text-xs">
                        @foreach (collect($errors->all())->unique() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}" class="mt-8 space-y-7 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8" @submit="submitting = true">
                @csrf

                {{-- Role picker --}}
                <fieldset>
                    <legend class="flex items-center gap-2 text-xs font-semibold text-slate-700"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-blue-600 text-[10px] text-white">1</span> I am a…</legend>

                    <div class="mt-2 grid grid-cols-2 gap-3">
                        @foreach ($roles as $role)
                            <label class="cursor-pointer">
                                <input type="radio" name="role" value="{{ $role->value }}" x-model="role" class="peer sr-only">
                                <div class="flex h-full items-center gap-3 rounded-xl border border-slate-200 bg-white p-3 transition hover:border-slate-300
                                            peer-checked:border-blue-600 peer-checked:bg-blue-50/60 peer-checked:ring-2 peer-checked:ring-blue-600/20
                                            peer-focus-visible:ring-2 peer-focus-visible:ring-blue-600">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="{{ $role->icon() }}" />
                                        </svg>
                                    </span>
                                    <span class="text-sm font-semibold text-slate-900">{{ $role->label() }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    @error('role') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror

                    <p x-cloak x-show="approval.includes(role)"
                       class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        This role needs administrator approval before you can sign in.
                    </p>
                </fieldset>

                {{-- Role-specific fields --}}
                <p class="flex items-center gap-2 border-t border-slate-100 pt-6 text-xs font-semibold text-slate-700"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-blue-600 text-[10px] text-white">2</span> About you</p>
                <div x-cloak x-show="role === 'student'" class="-mt-3 space-y-4">
                    <p class="text-xs text-slate-500">Use your name and student number exactly as in your school records.</p>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">First name</span>
                            <input name="first_name" :required="role === 'student'" value="{{ old('first_name') }}" autocomplete="given-name" class="{{ $field }}">
                            @error('first_name') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">Last name</span>
                            <input name="last_name" :required="role === 'student'" value="{{ old('last_name') }}" autocomplete="family-name" class="{{ $field }}">
                            @error('last_name') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                    </div>
                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Student number</span>
                        <input name="student_number" :required="role === 'student'" value="{{ old('student_number') }}" placeholder="e.g. 2024-00123" class="{{ $field }}">
                        @error('student_number') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>
                </div>

                <div x-cloak x-show="role === 'company_supervisor'" class="-mt-3">
                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Company</span>
                        <select name="company_id" :required="role === 'company_supervisor'" class="{{ $field }}">
                            <option value="">Select your company</option>
                            @foreach ($companies as $company)
                                <option value="{{ $company->id }}" @selected((string) old('company_id') === (string) $company->id)>{{ $company->name }}</option>
                            @endforeach
                        </select>
                        @error('company_id') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>
                </div>

                <div x-cloak x-show="role === 'faculty_supervisor'" class="-mt-3">
                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">College / Department</span>
                        <select name="department" :required="role === 'faculty_supervisor'" class="{{ $field }}">
                            <option value="">Select your college</option>
                            @foreach ($colleges as $college)
                                <option value="{{ $college->name }}" @selected(old('department') === $college->name)>{{ $college->name }} ({{ $college->code }})</option>
                            @endforeach
                        </select>
                        @error('department') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>
                </div>

                {{-- Account details --}}
                <p class="flex items-center gap-2 border-t border-slate-100 pt-6 text-xs font-semibold text-slate-700"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-blue-600 text-[10px] text-white">3</span> Your account</p>
                <div class="-mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Username</span>
                        <input name="username" value="{{ old('username') }}" autocomplete="username" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_\-]+" title="Letters, numbers, dashes and underscores only" class="{{ $field }}">
                        @error('username') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Email</span>
                        <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required class="{{ $field }}">
                        @error('email') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>
                </div>

                {{-- Password --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="flex items-center justify-between text-xs font-semibold text-slate-500">
                            Password
                            <button type="button" @click="showPassword = !showPassword" class="font-medium text-blue-600 hover:text-blue-700"
                                    x-text="showPassword ? 'Hide' : 'Show'">Show</button>
                        </span>
                        <input :type="showPassword ? 'text' : 'password'" name="password" x-model="pw" autocomplete="new-password" required minlength="8" class="{{ $field }}">
                        @error('password') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        <span x-show="pw.length" x-cloak class="mt-2 flex gap-1">
                            <template x-for="i in 4"><span class="h-1.5 flex-1 rounded-full" :class="i <= strength ? strengthBar : 'bg-slate-200'"></span></template>
                        </span>
                        <span class="mt-1 block text-[11px]" :class="checks.every(c => c.ok) ? 'text-emerald-600' : 'text-slate-400'">8+ characters, with a letter and a number</span>
                    </label>

                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Confirm password</span>
                        <input :type="showPassword ? 'text' : 'password'" name="password_confirmation" x-model="pw2" autocomplete="new-password" required class="{{ $field }}">
                        <span x-show="pw2.length && pw !== pw2" x-cloak class="mt-1 block text-[11px] text-rose-600">Passwords do not match</span>
                    </label>
                </div>

                <label class="flex items-start gap-3 text-xs text-slate-600">
                    <input type="checkbox" name="accept_privacy" value="1" required @checked(old('accept_privacy')) class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    <span>I agree to the <a href="{{ route('privacy') }}" target="_blank" class="font-semibold text-blue-600 hover:text-blue-700">Data Privacy Notice</a>.</span>
                </label>
                @error('accept_privacy') <p class="-mt-3 text-xs text-rose-600">{{ $message }}</p> @enderror

                <button :disabled="submitting || (pw2.length > 0 && pw !== pw2)"
                        class="w-full rounded-xl bg-gradient-to-r from-blue-600 to-blue-700 px-5 py-3.5 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:from-blue-700 hover:to-blue-800 disabled:cursor-not-allowed disabled:opacity-60"
                        x-text="submitting ? 'Please wait…' : (approval.includes(role) ? 'Request account' : 'Create account')">
                    Create account
                </button>

                <p class="text-center text-sm text-slate-500">
                    Already have an account?
                    <a href="{{ $loginUrl }}" class="font-semibold text-blue-600 hover:text-blue-700">Sign in</a>
                </p>
            </form>
        </div>
    </main>
</div>
</body>
</html>
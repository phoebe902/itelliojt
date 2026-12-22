@php
    $field = 'mt-1 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20';
@endphp

<x-layouts.app title="Settings">
    <div class="max-w-3xl">
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Administration</p>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">System settings</h1>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        @if (! empty($securityIssues))
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="font-semibold">Security settings need attention</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5">
                    @foreach ($securityIssues as $issue) <li>{{ $issue['detail'] }}</li> @endforeach
                </ul>
                <p class="mt-2 text-xs text-rose-600">Run <code>php artisan ojt:security-check</code> on the server for the full list.</p>
            </div>
        @endif

        @error('mail')
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</div>
        @enderror

        {{-- Why emails might not be arriving --}}
        <div class="mt-6 flex justify-end gap-4 text-xs font-semibold">
            <button type="button" @click="$dispatch('settings-toggle', true)" class="text-blue-600 hover:underline">Expand all</button>
            <button type="button" @click="$dispatch('settings-toggle', false)" class="text-blue-600 hover:underline">Collapse all</button>
        </div>

        <section class="mt-3 rounded-2xl border border-slate-200 bg-white shadow-sm" x-data="{ open: {{ $errors->has('mail') ? 'true' : 'false' }} }" @settings-toggle.window="open = $event.detail">
            <button type="button" @click="open = ! open" class="flex w-full items-center justify-between gap-4 p-5 text-left" :aria-expanded="open">
                <span>
                    <span class="block text-base font-semibold text-slate-900">Notification emails</span>
                    <span class="mt-0.5 block text-xs text-slate-500">Why the daily email may not be arriving, and a test button</span>
                </span>
                <svg class="h-5 w-5 shrink-0 text-slate-400 transition" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 9l-7 7-7-7" /></svg>
            </button>
            <div x-show="open" x-cloak class="border-t border-slate-200 px-6 pb-6 pt-4">
            <p class="text-xs text-slate-500">Everyone sees their notifications in the app. The daily email only goes out when all of these are in place.</p>

            <ul class="mt-4 space-y-3 text-sm">
                <li class="flex items-start gap-3">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $health['on'] ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                    <span class="text-slate-700">{{ $health['on'] ? 'Email reminders are switched on below.' : 'Email reminders are switched off. Turn on "Send email reminders" below and save.' }}</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $health['mailer'] === 'log' ? 'bg-rose-500' : 'bg-emerald-500' }}"></span>
                    <span class="text-slate-700">
                        @if ($health['mailer'] === 'log')
                            No mail server is set up (MAIL_MAILER=log): emails are only written to storage/logs/laravel.log. Add your SMTP details to .env, then use "Send me a test email".
                        @else
                            Mail is sent through "{{ $health['mailer'] }}".
                        @endif
                    </span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $health['lastRun'] ? 'bg-emerald-500' : 'bg-amber-400' }}"></span>
                    <span class="text-slate-700">
                        @if ($health['lastRun'])
                            Reminders last ran {{ $health['lastRun']->diffForHumans() }} ({{ (int) $health['lastSent'] }} {{ \Illuminate\Support\Str::plural('email', (int) $health['lastSent']) }}).
                        @else
                            Reminders have not run yet. The daily run needs <code>php artisan schedule:work</code> (or a cron entry for <code>schedule:run</code>). Without it, the first visit after 7:35 AM sends them.
                        @endif
                    </span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $health['optedIn'] ? 'bg-emerald-500' : 'bg-amber-400' }}"></span>
                    <span class="text-slate-700">{{ $health['optedIn'] }} active {{ \Illuminate\Support\Str::plural('person', $health['optedIn']) }} with an email address {{ $health['optedIn'] === 1 ? 'has' : 'have' }} reminders on (each person can switch theirs off on the Notifications page or Account).</span>
                </li>
            </ul>

            <div class="mt-5 flex flex-wrap gap-3">
                <form method="POST" action="{{ route('admin.settings.test-email') }}" data-confirm="Send a test email to {{ auth()->user()->email }}?">
                    @csrf
                    <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Send me a test email</button>
                </form>
                <form method="POST" action="{{ route('admin.settings.send-reminders') }}" data-confirm="Send today's reminder emails to everyone who has something due?">
                    @csrf
                    <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Send reminders now</button>
                </form>
            </div>
            </div>
        </section>

        {{-- University logo: printed on every student's accomplishment report --}}
        @php $schoolLogo = \App\Models\Setting::get('school_logo_path'); @endphp
        <section class="mt-4 rounded-2xl border border-slate-200 bg-white shadow-sm" x-data="{ open: {{ $errors->has('logo') ? 'true' : 'false' }} }" @settings-toggle.window="open = $event.detail">
            <button type="button" @click="open = ! open" class="flex w-full items-center justify-between gap-4 p-5 text-left" :aria-expanded="open">
                <span>
                    <span class="block text-base font-semibold text-slate-900">University logo</span>
                    <span class="mt-0.5 block text-xs text-slate-500">{{ $schoolLogo ? 'Logo uploaded' : 'No logo yet' }}</span>
                </span>
                <svg class="h-5 w-5 shrink-0 text-slate-400 transition" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 9l-7 7-7-7" /></svg>
            </button>
            <div x-show="open" x-cloak class="border-t border-slate-200 px-6 pb-6 pt-4">
            <p class="text-xs text-slate-500">Printed on the left of the header of every student's accomplishment report. Each college's coordinator adds the college logo on the right.</p>

            <div class="mt-5 flex flex-wrap items-center gap-6">
                <div class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                    @if ($schoolLogo)
                        <img src="{{ route('branding.school-logo') }}?v={{ md5($schoolLogo) }}" alt="University logo" class="h-full w-full object-contain p-1">
                    @else
                        <span class="text-[11px] text-slate-400">No logo</span>
                    @endif
                </div>

                <div class="min-w-0 flex-1">
                    <form method="POST" action="{{ route('admin.settings.school-logo.store') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                        @csrf
                        <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" required
                               class="block text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                        <button class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">{{ $schoolLogo ? 'Replace logo' : 'Upload logo' }}</button>
                    </form>
                    @error('logo') <p class="mt-2 text-xs text-rose-600">{{ $message }}</p> @enderror
                    <p class="mt-2 text-[11px] text-slate-400">PNG, JPG or WebP, up to 2 MB. A square image works best.</p>

                    @if ($schoolLogo)
                        <form method="POST" action="{{ route('admin.settings.school-logo.destroy') }}" data-confirm="Remove the university logo from all accomplishment reports?" class="mt-3">
                            @csrf @method('DELETE')
                            <button class="text-xs font-semibold text-rose-600 hover:text-rose-700">Remove logo</button>
                        </form>
                    @endif
                </div>
            </div>
            </div>
        </section>

        <form method="POST" action="{{ route('admin.settings.update') }}" class="mt-4 space-y-4" novalidate>
            @csrf @method('PUT')

            @foreach ($groups as $group => $fields)
                <section class="rounded-2xl border border-slate-200 bg-white shadow-sm"
                         x-data="{ open: {{ $errors->hasAny(array_keys($fields)) ? 'true' : 'false' }} }" @settings-toggle.window="open = $event.detail">
                    <button type="button" @click="open = ! open" class="flex w-full items-center justify-between gap-4 p-5 text-left" :aria-expanded="open">
                        <span>
                            <span class="block text-base font-semibold text-slate-900">{{ $group }}</span>
                            <span class="mt-0.5 block text-xs text-slate-500">{{ count($fields) }} {{ \Illuminate\Support\Str::plural('setting', count($fields)) }}</span>
                        </span>
                        <svg class="h-5 w-5 shrink-0 text-slate-400 transition" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 9l-7 7-7-7" /></svg>
                    </button>

                    <div x-show="open" x-cloak class="space-y-5 border-t border-slate-200 px-6 pb-6 pt-5">
                        @foreach ($fields as $key => $f)
                            @php $value = old($key, $values[$key]); @endphp

                            @if ($f['type'] === 'toggle')
                                <label class="flex cursor-pointer items-start justify-between gap-6">
                                    <span>
                                        <span class="block text-sm font-semibold text-slate-800">{{ $f['label'] }}</span>
                                        @isset($f['help']) <span class="mt-0.5 block text-xs text-slate-400">{{ $f['help'] }}</span> @endisset
                                    </span>
                                    <span class="relative mt-0.5 shrink-0">
                                        <input type="hidden" name="{{ $key }}" value="0">
                                        <input type="checkbox" name="{{ $key }}" value="1" @checked(filter_var($value, FILTER_VALIDATE_BOOLEAN)) class="peer sr-only">
                                        <span class="block h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-blue-600 peer-focus-visible:ring-2 peer-focus-visible:ring-blue-600 peer-focus-visible:ring-offset-2"></span>
                                        <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                                    </span>
                                </label>
                            @else
                                <label class="block">
                                    <span class="text-xs font-semibold text-slate-600">{{ $f['label'] }}</span>

                                    @if ($f['type'] === 'select')
                                        <select name="{{ $key }}" class="{{ $field }}">
                                            @foreach ($f['options'] as $optValue => $optLabel)
                                                <option value="{{ $optValue }}" @selected((string) $value === (string) $optValue)>{{ $optLabel }}</option>
                                            @endforeach
                                        </select>
                                    @elseif ($f['type'] === 'textarea')
                                        <textarea name="{{ $key }}" rows="{{ $f['rows'] ?? 4 }}" class="{{ $field }} font-mono text-xs">{{ $value }}</textarea>
                                    @else
                                        <input type="{{ $f['type'] }}" name="{{ $key }}" value="{{ $value }}"
                                               @isset($f['min']) min="{{ $f['min'] }}" @endisset
                                               @isset($f['max']) max="{{ $f['max'] }}" @endisset
                                               class="{{ $field }}">
                                    @endif

                                    @isset($f['help']) <span class="mt-1 block text-[11px] text-slate-400">{{ $f['help'] }}</span> @endisset
                                    @error($key) <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                                </label>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endforeach

            <div class="flex justify-end">
                <button class="rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 hover:bg-blue-700">
                    Save changes
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
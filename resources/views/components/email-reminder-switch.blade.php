@php
    $on   = (bool) auth()->user()?->email_reminders;
    $site = \App\Models\Setting::bool('email_reminders', false);
@endphp

<section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="text-lg text-slate-900">Email reminders</h2>

    <form method="POST" action="{{ route('account.email.update') }}" data-no-confirm class="mt-5">
        @csrf
        @method('PUT')
        <label class="flex cursor-pointer items-center justify-between gap-3">
            <span class="text-xs text-slate-600">Email me when something is due or waiting</span>
            <span class="relative shrink-0">
                <input type="hidden" name="email_reminders" value="0">
                <input type="checkbox" name="email_reminders" value="1" @checked($on) onchange="this.form.requestSubmit()" class="peer sr-only">
                <span class="block h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-blue-600 peer-focus-visible:ring-2 peer-focus-visible:ring-blue-600"></span>
                <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
            </span>
        </label>
    </form>

    @if (session('status') && str_contains(session('status'), 'eminder emails'))
        <p class="mt-3 text-[11px] font-semibold text-emerald-600">{{ session('status') }}</p>
    @endif
    <p class="mt-3 text-[11px] leading-relaxed text-slate-400">
        {{ $site ? 'Sent once a day, around 7:30 AM, only when there is something to tell you.' : 'The administrator has not switched email reminders on for the system yet, so none are sent for now.' }}
    </p>
</section>

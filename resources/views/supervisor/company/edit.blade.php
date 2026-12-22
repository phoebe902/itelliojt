@php
    $field = 'mt-1 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20';
@endphp

<x-layouts.app title="Company profile">
    <div class="max-w-2xl">
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">{{ $company->name }}</p>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Company profile</h1>

        @if (session('status')) <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div> @endif

        <form method="POST" action="{{ route('supervisor.company.update') }}" class="mt-8 space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf @method('PUT')

            <label class="block">
                <span class="text-xs font-semibold text-slate-600">Company name</span>
                <input name="name" value="{{ old('name', $company->name) }}" required class="{{ $field }}">
                @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="text-xs font-semibold text-slate-600">Industry</span>
                    <input name="industry" value="{{ old('industry', $company->industry) }}" class="{{ $field }}">
                    @error('industry') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="text-xs font-semibold text-slate-600">City / address</span>
                    <input name="city" value="{{ old('city', $company->city) }}" class="{{ $field }}">
                    @error('city') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </label>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="text-xs font-semibold text-slate-600">Contact email</span>
                    <input type="email" name="contact_email" value="{{ old('contact_email', $company->contact_email) }}" class="{{ $field }}">
                    @error('contact_email') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="text-xs font-semibold text-slate-600">Contact phone</span>
                    <input name="contact_phone" value="{{ old('contact_phone', $company->contact_phone) }}" class="{{ $field }}">
                    @error('contact_phone') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </label>
            </div>

            <label class="block">
                <span class="text-xs font-semibold text-slate-600">Street address</span>
                <input name="address" value="{{ old('address', $company->address) }}" class="{{ $field }}">
                @error('address') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="text-xs font-semibold text-slate-600">Open slots for interns</span>
                <input type="number" name="open_slots" min="0" max="500" required value="{{ old('open_slots', $open) }}" class="{{ $field }}">
                <span class="mt-1 block text-[11px] text-slate-400">{{ $placed }} {{ \Illuminate\Support\Str::plural('intern', $placed) }} placed now. Students can apply while this is above 0.</span>
                @error('open_slots') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="text-xs font-semibold text-slate-600">Work mode</span>
                <select name="work_mode" class="{{ $field }}">
                    @foreach ($modes as $m)
                        <option value="{{ $m }}" @selected(old('work_mode', $company->work_mode ?: 'On-site') === $m)>{{ $m }}</option>
                    @endforeach
                </select>
            </label>

            <label class="block">
                <span class="text-xs font-semibold text-slate-600">About the company</span>
                <textarea name="about" rows="4" maxlength="1000" class="{{ $field }}">{{ old('about', $company->about) }}</textarea>
                @error('about') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="text-xs font-semibold text-slate-600">Focus areas</span>
                <input name="focus" value="{{ old('focus', implode(', ', $company->focus ?? [])) }}" placeholder="Web Development, UI/UX, Networking" class="{{ $field }}">
                <span class="mt-1 block text-[11px] text-slate-400">Separate with commas (up to 8).</span>
            </label>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="text-xs font-semibold text-slate-600">Primary supervisor</span>
                    <input name="supervisor_name" value="{{ old('supervisor_name', $company->supervisor_name) }}" class="{{ $field }}">
                </label>
            </div>

            <div class="flex justify-end pt-2">
                <button class="rounded-xl bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 hover:bg-blue-700">Save profile</button>
            </div>
        </form>
    </div>
</x-layouts.app>

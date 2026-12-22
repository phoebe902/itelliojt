@php
    $isAdmin = auth()->user()->role === \App\Enums\UserRole::Administrator;
    $ag      = $company->agreement_status;
    $agTone  = ['active' => 'bg-emerald-50 text-emerald-700', 'expiring' => 'bg-amber-50 text-amber-700', 'expired' => 'bg-rose-50 text-rose-700'][$ag] ?? 'bg-slate-100 text-slate-500';
    $open    = max(0, (int) $company->capacity - $company->students_count);
    $row     = fn ($label, $value) => filled($value) ? ['label' => $label, 'value' => $value] : null;
@endphp
<x-layouts.app :title="$company->name">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('companies.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">&larr; Partner companies</a>
            <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">{{ $company->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ collect([$company->industry, $company->city, $company->work_mode])->filter()->implode(' · ') ?: 'No details yet' }}</p>
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach ($company->colleges as $col)
                    <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700" title="{{ $col->name }}">{{ $col->code }}</span>
                @endforeach
                @unless ($company->is_active)
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-500">Inactive</span>
                @endunless
            </div>
        </div>
        @if ($isAdmin)
            <a href="{{ route('companies.edit', $company) }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
        @endif
    </div>

    <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs text-slate-500">Interns placed</p><p class="mt-1 text-2xl font-medium text-slate-900">{{ $company->students_count }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs text-slate-500">Open slots</p><p class="mt-1 text-2xl font-medium text-slate-900">{{ $open }}<span class="text-base text-slate-400"> / {{ $company->capacity }}</span></p></div>
        <a href="{{ route('companies.ratings', $company) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:bg-slate-50"><p class="text-xs text-slate-500">Rating</p><p class="mt-1 text-2xl font-medium text-slate-900">★ {{ $company->rating ?? '—' }}</p><p class="text-[11px] text-slate-400">{{ $company->ratings_count }} {{ \Illuminate\Support\Str::plural('rating', $company->ratings_count) }}</p></a>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs text-slate-500">Agreement</p>
            <p class="mt-2"><span class="rounded-full px-3 py-1 text-xs font-medium {{ $agTone }}">{{ $ag === 'none' ? 'None on file' : ($company->agreement_type ?: 'Agreement') . ' · ' . $ag }}</span></p></div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-1">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-medium text-slate-900">Contact</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    @foreach (array_filter([
                        $row('Email', $company->contact_email), $row('Phone', $company->contact_phone),
                        $row('Address', $company->address), $row('Primary supervisor', $company->supervisor_name),
                    ]) as $r)
                        <div>
                            <dt class="text-[11px] uppercase tracking-wide text-slate-400">{{ $r['label'] }}</dt>
                            <dd class="mt-0.5 text-slate-800">
                                @if ($r['label'] === 'Email') <a href="mailto:{{ $r['value'] }}" class="text-blue-600 hover:underline">{{ $r['value'] }}</a>
                                @else {{ $r['value'] }} @endif
                            </dd>
                        </div>
                    @endforeach
                    @if (! $company->contact_email && ! $company->contact_phone && ! $company->address && ! $company->supervisor_name)
                        <p class="text-xs text-slate-400">No contact details recorded yet.</p>
                    @endif
                </dl>
            </section>

            @if ($company->agreement_type || $company->agreement_start || $company->agreement_end || $company->partnership_notes)
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-medium text-slate-900">Partnership agreement</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        @foreach (array_filter([
                            $row('Type', $company->agreement_type), $row('Starts', $company->agreement_start?->format('M j, Y')),
                            $row('Ends', $company->agreement_end?->format('M j, Y')), $row('Notes', $company->partnership_notes),
                        ]) as $r)
                            <div><dt class="text-[11px] uppercase tracking-wide text-slate-400">{{ $r['label'] }}</dt><dd class="mt-0.5 whitespace-pre-line text-slate-800">{{ $r['value'] }}</dd></div>
                        @endforeach
                    </dl>
                </section>
            @endif

            @if ($company->about || ! empty($company->focus))
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-medium text-slate-900">About</h2>
                    @if ($company->about) <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $company->about }}</p> @endif
                    @if (! empty($company->focus))
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach ((array) $company->focus as $f) <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] text-slate-600">{{ $f }}</span> @endforeach
                        </div>
                    @endif
                </section>
            @endif
        </div>

        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-medium text-slate-900">Supervisors</h2>
                <div class="mt-4 grid gap-6 sm:grid-cols-2">
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-slate-400">Company supervisors</p>
                        <ul class="mt-2 space-y-1.5 text-sm text-slate-700">
                            @forelse ($contacts as $c) <li>{{ $c->full_name }} <span class="text-xs text-slate-400">{{ $c->email }}</span></li>
                            @empty <li class="text-xs text-slate-400">No account yet.</li> @endforelse
                        </ul>
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-slate-400">Faculty supervisors</p>
                        <ul class="mt-2 space-y-1.5 text-sm text-slate-700">
                            @forelse ($faculty as $f) <li>{{ $f->full_name }} <span class="text-xs text-slate-400">{{ $f->email }}</span></li>
                            @empty <li class="text-xs text-slate-400">Nobody follows this company yet.</li> @endforelse
                        </ul>
                    </div>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="border-b border-slate-100 p-6"><h2 class="text-base font-medium text-slate-900">Interns placed here</h2></header>
                <table class="w-full text-left text-sm">
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($interns as $s)
                            <tr>
                                <td class="px-6 py-3"><a href="{{ route('students.show', $s) }}" class="font-medium text-slate-900 hover:text-blue-700">{{ $s->full_name }}</a>
                                    <p class="text-[11px] text-slate-400">{{ $s->student_number }} · {{ $s->program?->code }}</p></td>
                                <td class="px-6 py-3 text-xs text-slate-500">{{ $s->faculty?->full_name ?? 'No faculty supervisor' }}</td>
                                <td class="px-6 py-3 text-right text-xs text-slate-500">{{ round($s->progress) }}%</td>
                            </tr>
                        @empty
                            <tr><td class="px-6 py-10 text-center text-sm text-slate-400">No interns placed here{{ auth()->user()->role === \App\Enums\UserRole::FacultySupervisor ? ' that you follow' : '' }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-layouts.app>

@php
    $program     = \App\Models\Setting::get('program_name', 'OJT Program');
    $institution = \App\Models\Setting::get('institution', 'the institution');
    $contact     = \App\Models\Setting::get('support_email');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Privacy Notice | IntelliOJT</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
    <main class="mx-auto max-w-3xl px-5 py-12">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">&larr; Back</a>
        <h1 class="mt-4 text-4xl font-normal tracking-tight text-slate-900">Data Privacy Notice</h1>
        <p class="mt-2 text-sm text-slate-500">{{ $program }} · {{ $institution }} · IntelliOJT</p>

        <div class="mt-8 space-y-7 rounded-2xl border border-slate-200 bg-white p-8 text-sm leading-relaxed text-slate-600 shadow-sm">
            <p>
                {{ $institution }} runs IntelliOJT to manage on-the-job training. We respect your privacy and handle your personal
                information in line with the Data Privacy Act of 2012 (Republic Act No. 10173), its implementing rules, and the institution's own policies.
            </p>

            <section>
                <h2 class="text-base font-semibold text-slate-900">What we collect</h2>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li>Account details: name, username, email, role, and student number or department where relevant.</li>
                    <li>OJT records: program, host company, placement dates, hours rendered, attendance times and weekly task proof.</li>
                    <li>Documents you upload as OJT requirements, and applications you send to companies.</li>
                    <li>Evaluations, monitoring reports and progress notes written about you by supervisors and faculty.</li>
                    <li>Activity records (sign-ins and changes made in the system) kept for accountability.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-base font-semibold text-slate-900">Why we collect it</h2>
                <p class="mt-2">To run the OJT program: verifying requirements, placing students with partner companies, recording and verifying hours, evaluating performance, monitoring progress, identifying students who may need help, and producing reports required by the institution.</p>
            </section>

            <section>
                <h2 class="text-base font-semibold text-slate-900">Who can see it</h2>
                <p class="mt-2">Only people who need it for their role: the OJT coordinator, administrators, your faculty supervisor, your company supervisor (for your own placement). Other students cannot see your records. We do not sell your information. Your host company only sees information related to your placement with it.</p>
            </section>

            <section>
                <h2 class="text-base font-semibold text-slate-900">How long we keep it</h2>
                <p class="mt-2">OJT records are kept as long as the institution's records policy requires, and are then securely archived or deleted.</p>
            </section>

            <section>
                <h2 class="text-base font-semibold text-slate-900">How we protect it</h2>
                <p class="mt-2">Access is limited by role and protected by sign-in, passwords are stored in hashed form, important actions are logged in an audit trail, and the data is backed up regularly.</p>
            </section>

            <section>
                <h2 class="text-base font-semibold text-slate-900">Your rights</h2>
                <p class="mt-2">You may ask to access, correct or object to the processing of your personal information, and to request its deletion where the law allows. Some records must be kept to meet institutional requirements.</p>
            </section>

            <section>
                <h2 class="text-base font-semibold text-slate-900">Contact</h2>
                <p class="mt-2">
                    For privacy questions or requests, contact the OJT coordinator or the institution's Data Protection Officer
                    @if ($contact) at <a href="mailto:{{ $contact }}" class="font-semibold text-blue-600">{{ $contact }}</a>@endif.
                </p>
            </section>
        </div>
    </main>
</body>
</html>

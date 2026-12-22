<x-layouts.app title="Import students">

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Administration</p>
            <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Import eligible students</h1>
        </div>
        <a href="{{ route('students.index') }}" class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">View student records</a>
    </div>

    @if ($errors->has('file'))
        <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first('file') }}</div>
    @endif

    @if (session('import'))
        @php $r = session('import'); @endphp
        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg text-slate-900">Import finished</h2>
            <div class="mt-4 grid grid-cols-3 gap-4 text-center">
                <div class="rounded-xl bg-emerald-50 p-4"><p class="text-2xl font-semibold text-emerald-700">{{ $r['created'] }}</p><p class="text-xs text-emerald-700">Added</p></div>
                <div class="rounded-xl bg-slate-50 p-4"><p class="text-2xl font-semibold text-slate-700">{{ $r['skipped'] }}</p><p class="text-xs text-slate-500">Already on the list</p></div>
                <div class="rounded-xl bg-rose-50 p-4"><p class="text-2xl font-semibold text-rose-700">{{ count($r['errors']) }}</p><p class="text-xs text-rose-700">Rows with problems</p></div>
            </div>
            @if ($r['errors'])
                <p class="mt-5 text-sm font-semibold text-slate-900">Rows that were not imported</p>
                <ul class="mt-2 max-h-64 list-disc space-y-1 overflow-y-auto pl-5 text-sm text-slate-600">
                    @foreach ($r['errors'] as $msg) <li>{{ $msg }}</li> @endforeach
                </ul>
                <p class="mt-3 text-xs text-slate-400">Fix those rows and import the file again. Students already on the list are skipped, so nothing is duplicated.</p>
            @endif
        </section>
    @endif

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[1fr_340px]">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg text-slate-900">Upload a CSV file</h2>
            <form method="POST" action="{{ route('admin.students.import.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf
                <input type="file" name="file" accept=".csv,text/csv,text/plain" required
                       class="block w-full rounded-xl border border-slate-200 bg-white text-sm text-slate-600 file:mr-4 file:border-0 file:bg-blue-50 file:px-4 file:py-3 file:text-sm file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
                <button class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700">Import students</button>
            </form>

            <div class="mt-8 border-t border-slate-100 pt-6 text-sm text-slate-600">
                <p class="font-semibold text-slate-900">File format</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li>The first row is a header. Required columns: <code>student_number</code>, <code>first_name</code>, <code>last_name</code>, <code>college</code> (like <code>CICT</code>) and <code>program</code> (like <code>BSIT</code>). Both must already exist; the program decides the OJT hours.</li>
                    <li>Optional column: <code>required_hours</code> (leave blank to use the program's hours).</li>
                    <li>Up to {{ number_format($maxRows) }} rows and 2 MB per file. Comma or semicolon separated.</li>
                    <li>Students whose number is already on the list are skipped. If you save from Excel, keep student numbers as text so leading zeros are not lost.</li>
                </ul>
                <a href="{{ route('admin.students.import.template') }}" class="mt-4 inline-block font-semibold text-blue-600 hover:text-blue-700">Download a template</a>
            </div>
        </section>

        <aside class="space-y-6 self-start">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg text-slate-900">Eligible list</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Students on the list</dt><dd class="font-semibold text-slate-900">{{ number_format($total) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">With an account</dt><dd class="font-semibold text-slate-900">{{ number_format($registered) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Not signed up yet</dt><dd class="font-semibold text-slate-900">{{ number_format(max(0, $total - $registered)) }}</dd></div>
                </dl>
            </section>
            <section class="rounded-2xl border border-blue-100 bg-blue-50/60 p-6 text-sm text-slate-600">
                <p class="font-semibold text-slate-900">How sign-up uses this list</p>
                <p class="mt-2">The student enters their first name, last name and student number. The account is only created if all three match a record here, and each student number can be used for one account.</p>
                <p class="mt-2">To have each new account approved by an administrator first, turn on "Require approval for student accounts" in Settings.</p>
            </section>
        </aside>
    </div>

</x-layouts.app>

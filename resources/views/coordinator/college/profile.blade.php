<x-layouts.app title="College profile">
    <div class="max-w-3xl">
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">{{ $college->name }}</p>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">College profile</h1>
        <p class="mt-2 text-sm text-slate-500">How {{ $college->code }} appears on printed documents.</p>

        @if (session('status')) <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div> @endif
        @if ($errors->any()) <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div> @endif

        <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">College details</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-[11px] uppercase tracking-wide text-slate-400">Name</dt><dd class="mt-0.5 text-slate-800">{{ $college->name }}</dd></div>
                <div><dt class="text-[11px] uppercase tracking-wide text-slate-400">Code</dt><dd class="mt-0.5 text-slate-800">{{ $college->code }}</dd></div>
            </dl>
            <p class="mt-3 text-[11px] text-slate-400">The name and code are managed by the administrator.</p>
        </section>

        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">College logo</h2>
            <p class="mt-1 text-xs text-slate-400">Printed on the right of the header of your students' accomplishment reports. The university logo on the left is set by the administrator.</p>

            <div class="mt-5 flex flex-wrap items-center gap-6">
                <div class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                    @if ($college->logo_path)
                        <img src="{{ route('branding.college-logo', $college) }}?v={{ md5($college->logo_path) }}" alt="{{ $college->code }} logo" class="h-full w-full object-contain p-1">
                    @else
                        <span class="text-[11px] text-slate-400">No logo</span>
                    @endif
                </div>

                <div class="min-w-0 flex-1">
                    <form method="POST" action="{{ route('college.profile.logo.store') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                        @csrf
                        <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" required
                               class="block text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                        <button class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">{{ $college->logo_path ? 'Replace logo' : 'Upload logo' }}</button>
                    </form>
                    <p class="mt-2 text-[11px] text-slate-400">PNG, JPG or WebP, up to 2 MB. A square image works best.</p>

                    @if ($college->logo_path)
                        <form method="POST" action="{{ route('college.profile.logo.destroy') }}" onsubmit="return confirm('Remove the college logo from accomplishment reports?')" class="mt-3">
                            @csrf @method('DELETE')
                            <button class="text-xs font-semibold text-rose-600 hover:text-rose-700">Remove logo</button>
                        </form>
                    @endif
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>

{{-- Shared left panel of the sign in / sign up pages --}}
<aside class="relative hidden overflow-hidden bg-[#06173d] text-white lg:block"
       style="background-image:
                radial-gradient(circle at 85% 12%, rgba(99,102,241,.35), transparent 38%),
                radial-gradient(circle at 20% 92%, rgba(37,99,235,.40), transparent 42%),
                linear-gradient(rgba(255,255,255,.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,.03) 1px, transparent 1px);
              background-size: auto, auto, 44px 44px, 44px 44px;">
    <div class="relative flex h-full min-h-screen flex-col justify-between px-14 py-12 xl:px-[72px]">

        <div class="flex items-center gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 shadow-lg shadow-blue-900/50">
                <svg class="h-6 w-6 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 17l5-5 3 3 6-7" /><path d="M14 8h5v5" />
                </svg>
            </div>
            <div>
                <p class="text-lg font-semibold leading-tight">IntelliOJT</p>
                <p class="text-[11px] text-blue-200/60">On-the-Job Training Management</p>
            </div>
        </div>

        <div class="max-w-lg">
            <h2 class="text-[44px] font-semibold leading-[1.1] tracking-tight xl:text-[48px]">Turn every OJT journey into a success story.</h2>
            <p class="mt-5 max-w-md text-base leading-7 text-blue-100/70">One place for placements, daily logs, weekly tasks and evaluations, with early warnings when an intern needs help.</p>

            <ul class="mt-9 space-y-4 text-sm text-blue-100/80">
                @foreach ([
                    ['M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z', 'Verified daily attendance and weekly tasks'],
                    ['M3 13l4-4 4 4 5-6 5 5M3 21h18', 'Predictive forecasts that flag interns at risk'],
                    ['M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', 'Evaluations and requirements in one record'],
                ] as [$path, $text])
                    <li class="flex items-center gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/10 ring-1 ring-white/10">
                            <svg class="h-4 w-4 text-blue-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $path }}" /></svg>
                        </span>
                        {{ $text }}
                    </li>
                @endforeach
            </ul>
        </div>

        <p class="text-[11px] text-blue-200/50">&copy; {{ now()->year }} University of Northwestern Mindanao</p>
    </div>
</aside>

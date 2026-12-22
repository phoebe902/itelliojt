@php
    $icons = [
        'print'    => 'M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z',
        'clipboard'=> 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z',
        'clock'    => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'check'    => 'M4.5 12.75l6 6 9-13.5',
        'arrow'    => 'M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3',
    ];

    /* ---- Form header (edit once, applies to every printed page) ---- */
    $form = [
        'country'    => 'Republic of the Philippines',
        'school'     => $head['school'],     // set by the administrator (Settings > Institution)
        'college'    => $head['college'],    // the student's own college
        'title'      => 'ON-THE-JOB-TRAINING WEEKLY REPORT',
        'docNo'      => 'OICT_OJT02',
        'issueNo'    => '02',
        'revisionNo' => '01',
        'effectivity'=> 'February 2026',
        'logoLeft'   => $head['logoLeft'],   // university logo, uploaded by the administrator
        'logoRight'  => $head['logoRight'],  // college logo, uploaded by the college's coordinator
    ];
@endphp

<x-layouts.app title="Accomplishment report">

    <style>
        .oj-sheet { font-family: Arial, Helvetica, sans-serif; color: #000; }
        .oj-sheet table { border-collapse: collapse; }

        @page { size: A4 portrait; margin: 12mm; }

        @media print {
            html, body { height: auto !important; overflow: visible !important; background: #fff !important; }
            body * { visibility: hidden !important; }
            .oj-print-area, .oj-print-area * { visibility: visible !important; }
            .oj-print-area { position: absolute !important; left: 0; top: 0; width: 100% !important; margin: 0 !important; padding: 0 !important; background: #fff !important; }
            .oj-sheet { box-shadow: none !important; border: 0 !important; width: 100% !important; max-width: none !important; margin: 0 !important; padding: 0 !important; }
            .oj-sheet + .oj-sheet { break-before: page; page-break-before: always; }
            .oj-sheet, .oj-sheet tr { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>

    <div x-data="accomplishmentReport">

        {{-- Header --}}
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Student workspace</p>
                <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Accomplishment report</h1>
            </div>

            <div class="flex items-center gap-3">
                <button type="button" @click="print()" :disabled="!current || current.weeks.length === 0"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['print'] }}" /></svg>
                    Print report
                </button>
                <button type="button" @click="print()" :disabled="!current || current.weeks.length === 0"
                        title="Choose “Save as PDF” in the print dialog"
                        class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['arrow'] }}" /></svg>
                    Export PDF
                </button>
            </div>
        </div>

        {{-- Stat cards --}}
        <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3">
            <div class="flex items-center gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['clipboard'] }}" /></svg>
                </span>
                <div>
                    <p class="text-xs text-slate-500">Approved weeks</p>
                    <p class="text-2xl font-medium text-slate-900" x-text="approvedWeeks()"></p>
                    <p class="text-[11px] text-slate-400">Automatically added to this report</p>
                </div>
            </div>

            <div class="flex items-center gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['clock'] }}" /></svg>
                </span>
                <div>
                    <p class="text-xs text-slate-500">Credited hours</p>
                    <p class="text-2xl font-medium text-slate-900" x-text="creditedHours()"></p>
                    <p class="text-[11px] text-slate-400">of <span x-text="totalHours"></span> required OJT hours</p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-slate-700">Overall completion</p>
                    <p class="text-sm font-semibold text-blue-600"><span x-text="pct()"></span>%</p>
                </div>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                    <span class="block h-full rounded-full bg-blue-600 transition-all" :style="`width: ${pct()}%`"></span>
                </div>
                <p class="mt-3 text-[11px] text-slate-400"><span x-text="totalHours - creditedHours()"></span> hours remaining</p>
            </div>
        </div>

        {{-- Report workspace --}}
        <div class="mt-8 grid grid-cols-1 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:grid-cols-[250px_1fr]">

            {{-- Periods --}}
            <aside class="border-b border-slate-200 p-5 lg:border-b-0 lg:border-r">
                <h2 class="text-base font-medium text-slate-900">Report periods</h2>

                <ul class="mt-4 space-y-2">
                    <template x-for="p in periods" :key="p.key">
                        <li>
                            <button type="button" @click="selected = p.key"
                                    :class="selected === p.key ? 'border-blue-200 bg-blue-50/70' : 'border-slate-200 hover:bg-slate-50'"
                                    class="flex w-full items-center gap-3 rounded-xl border p-3 text-left transition">
                                <span class="flex h-10 w-10 shrink-0 flex-col items-center justify-center rounded-lg bg-blue-600 text-white">
                                    <span class="text-[8px] font-semibold leading-none" x-text="p.short"></span>
                                    <span class="text-[11px] font-semibold leading-tight" x-text="p.year"></span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-xs font-semibold text-slate-900" x-text="p.label"></span>
                                    <span class="block text-[10px] text-slate-400"><span x-text="p.weeks.length"></span> approved <span x-text="p.weeks.length === 1 ? 'week' : 'weeks'"></span></span>
                                </span>
                                <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['arrow'] }}" /></svg>
                            </button>
                        </li>
                    </template>
                </ul>

                <div class="mt-4 flex items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/60 p-3">
                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white">
                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['check'] }}" /></svg>
                    </span>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-800">Automatically updated</p>
                        <p class="mt-0.5 text-[10px] leading-relaxed text-slate-500">New tasks appear here after your company supervisor approves the proof.</p>
                    </div>
                </div>
            </aside>

            {{-- Preview --}}
            <section class="min-w-0 bg-slate-50/60 p-5 sm:p-8">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <p class="flex items-center gap-2 text-xs text-slate-500">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        <span class="font-semibold text-slate-800" x-text="current ? current.label + ' report' : ''"></span>
                        <span class="text-[10px] text-slate-400">Last updated today</span>
                    </p>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-600">
                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['check'] }}" /></svg>
                        Up to date
                    </span>
                </div>

                {{-- Printable area: one sheet per approved week --}}
                <div class="oj-print-area space-y-8">
                    <template x-for="w in (current ? current.weeks : [])" :key="w.no">
                        <article class="oj-sheet mx-auto w-full max-w-[794px] border border-slate-200 bg-white px-6 py-8 text-[12px] shadow-md sm:px-12">

                            {{-- Letterhead --}}
                            <table class="w-full border border-black">
                                <tr>
                                    <td class="w-24 border border-black p-2 text-center align-middle">
                                        @if ($form['logoLeft'])
                                            <img src="{{ $form['logoLeft'] }}" alt="" class="mx-auto h-16 w-16 object-contain">
                                        @else
                                            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full border border-dashed border-slate-400 text-[8px] text-slate-400">LOGO</div>
                                        @endif
                                    </td>
                                    <td class="border border-black p-2 text-center align-middle leading-snug">
                                        <p class="text-[11px]">{{ $form['country'] }}</p>
                                        <p class="text-[12px] font-bold">{{ $form['school'] }}</p>
                                        @if ($form['college'])<p class="mt-1 text-[11px] font-bold italic">{{ $form['college'] }}</p>@endif
                                        <p class="mt-1 text-[12px] font-bold">{{ $form['title'] }}</p>
                                    </td>
                                    <td class="w-24 border border-black p-2 text-center align-middle">
                                        @if ($form['logoRight'])
                                            <img src="{{ $form['logoRight'] }}" alt="" class="mx-auto h-16 w-16 object-contain">
                                        @else
                                            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full border border-dashed border-slate-400 text-[8px] text-slate-400">LOGO</div>
                                        @endif
                                    </td>
                                    <td class="w-40 border border-black p-0 align-top text-[10px]">
                                        <table class="w-full">
                                            <tr><td colspan="2" class="border-b border-black px-1.5 py-1">Document No.<br><span class="font-bold">{{ $form['docNo'] }}</span></td></tr>
                                            <tr>
                                                <td class="border-b border-r border-black px-1.5 py-1">Issue No.<br><span class="font-bold">{{ $form['issueNo'] }}</span></td>
                                                <td class="border-b border-black px-1.5 py-1">Revision No.<br><span class="font-bold">{{ $form['revisionNo'] }}</span></td>
                                            </tr>
                                            <tr><td colspan="2" class="px-1.5 py-1">Effectivity Date:<br><span class="font-bold">{{ $form['effectivity'] }}</span></td></tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            {{-- Trainee details --}}
                            <div class="mt-8 space-y-1.5 text-[12px]">
                                <p>Name of Student Trainee: <span class="font-bold underline" x-text="intern.name"></span></p>
                                <p>Name of Company/Host Training Establishment: <span class="font-bold underline" x-text="intern.company"></span></p>
                                <p>Department (if applicable): <span class="font-bold underline" x-text="intern.department || 'N/A'"></span></p>
                                <p>OJT Supervisor: <span class="font-bold underline" x-text="intern.supervisor"></span></p>
                            </div>

                            <h3 class="mt-7 text-center text-[15px] font-bold tracking-wide">DAILY WORK ACTIVITIES</h3>
                            <p class="mt-1 text-center text-[13px] font-bold">for the Week <span class="underline" x-text="w.range"></span></p>

                            {{-- Daily table --}}
                            <table class="mt-3 w-full border border-black text-[12px]">
                                <thead>
                                    <tr>
                                        <th class="w-28 border border-black px-2 py-1.5 text-center font-bold">DATE</th>
                                        <th class="border border-black px-2 py-1.5 text-center font-bold">DAILY ACCOMPLISHMENTS</th>
                                        <th class="w-28 border border-black px-2 py-1.5 text-center font-bold leading-tight">NO. OF WORKING HOURS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="d in w.days" :key="d.date">
                                        <tr>
                                            <td class="h-[62px] border border-black px-2 py-2 text-center align-middle" x-text="d.date"></td>
                                            <td class="border border-black px-3 py-2 align-middle leading-snug" x-text="d.text"></td>
                                            <td class="border border-black px-2 py-2 text-center align-middle" x-text="d.hours + ' hours'"></td>
                                        </tr>
                                    </template>
                                    <tr>
                                        <td colspan="2" class="border border-black px-3 py-1.5 text-right font-bold">TOTAL HOURS FOR THE WEEK</td>
                                        <td class="border border-black px-2 py-1.5 text-center font-bold" x-text="weekHours(w) + ' hours'"></td>
                                    </tr>
                                </tbody>
                            </table>

                            {{-- Signatures --}}
                            <div class="mt-12 grid grid-cols-2 gap-12 text-center text-[11px]">
                                <div>
                                    <p class="min-h-[28px] text-[15px] italic" style="font-family: 'Brush Script MT', 'Segoe Script', cursive;" x-text="intern.name"></p>
                                    <div class="border-t border-black pt-1">
                                        <p><span class="font-bold">NAME</span> and Signature of Student Trainee/ <span x-text="w.approvedOn"></span></p>
                                    </div>
                                </div>
                                <div>
                                    <p class="min-h-[28px] text-[15px] italic" style="font-family: 'Brush Script MT', 'Segoe Script', cursive;" x-text="intern.supervisor"></p>
                                    <div class="border-t border-black pt-1">
                                        <p><span class="font-bold">NAME</span> and Signature of OJT Supervisor/ <span x-text="w.approvedOn"></span></p>
                                        <p class="mt-0.5 text-[9px] text-slate-500">Digitally approved through Intellio JT</p>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </template>
                </div>

                <p x-show="!current || current.weeks.length === 0" x-cloak class="py-20 text-center text-sm text-slate-400">
                    No approved weeks yet. Once your supervisor approves a weekly task, it will appear here.
                </p>
            </section>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('accomplishmentReport', () => ({
                intern: @json($intern),
                periods: @json($periods),
                totalHours: {{ $totalHours }},
                selected: @json($periods[0]['key'] ?? null),

                get current() {
                    return this.periods.find(p => p.key === this.selected) || null;
                },
                weekHours(w) {
                    return w.days.reduce((sum, d) => sum + d.hours, 0);
                },
                creditedHours() {
                    return this.periods.reduce((s, p) => s + p.weeks.reduce((t, w) => t + this.weekHours(w), 0), 0);
                },
                approvedWeeks() {
                    return this.periods.reduce((s, p) => s + p.weeks.length, 0);
                },
                pct() {
                    return Math.min(100, Math.round((this.creditedHours() / this.totalHours) * 100));
                },
                print() {
                    window.print();
                },
            }));
        });
    </script>
</x-layouts.app>
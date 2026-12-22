<x-layouts.app title="My evaluations">

    <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Intern</p>
        <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">My evaluations</h1>
    </div>

    @if (session('status'))
        <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    {{-- Rate the host company --}}
    @if ($company)
        <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" x-data="{ score: {{ (int) old('score', $myRating?->score ?? 0) }}, hover: 0 }">
            <h2 class="text-lg text-slate-900">Rate {{ $company->name }}</h2>
            <p class="mt-1 text-sm text-slate-500">Tell your coordinator how your placement is going. Your comment is shown without your name, and you can change it any time.</p>

            <form method="POST" action="{{ route('student.company-rating.store') }}" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="score" :value="score">
                <div class="flex items-center gap-1" role="radiogroup" aria-label="Rating">
                    @foreach ([1, 2, 3, 4, 5] as $n)
                        <button type="button" role="radio" :aria-checked="score === {{ $n }}" aria-label="{{ $n }} {{ \Illuminate\Support\Str::plural('star', $n) }}"
                                @click="score = {{ $n }}" @mouseenter="hover = {{ $n }}" @mouseleave="hover = 0"
                                class="text-2xl leading-none transition" :class="(hover || score) >= {{ $n }} ? 'text-amber-400' : 'text-slate-200'">★</button>
                    @endforeach
                    <span class="ml-3 text-xs text-slate-400" x-text="score ? score + ' of 5' : 'Not rated yet'"></span>
                </div>
                @error('score') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

                <label class="block">
                    <span class="text-xs font-semibold text-slate-600">Comment (optional)</span>
                    <textarea name="comment" rows="3" maxlength="1000" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20" placeholder="Supervision, learning, workload, working conditions...">{{ old('comment', $myRating?->comment) }}</textarea>
                    @error('comment') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </label>

                <button class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">{{ $myRating ? 'Update rating' : 'Submit rating' }}</button>
            </form>
        </section>
    @endif

    <div class="mt-8 space-y-6">
        @forelse ($evaluations as $e)
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 p-6">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg text-slate-900">{{ $e['term'] }} evaluation</h2>
                            @if ($e['signed'])
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Signed</span>
                            @endif
                            <span class="rounded-full {{ $e['reviewed'] ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-blue-700' }} px-2.5 py-0.5 text-xs font-semibold">
                                {{ $e['reviewed'] ? 'Reviewed by coordinator' : 'Submitted' }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-slate-500">
                            By {{ $e['evaluator'] }}@if ($e['date']) &middot; {{ $e['date'] }}@endif
                        </p>
                        @if ($e['signed'])
                            <p class="mt-1 text-xs text-slate-400">Digitally signed by {{ $e['signer'] }} on {{ $e['signedAt'] }}</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-4">
                        @if ($e['score'] !== null)
                            <div class="text-right">
                                <p class="text-2xl font-semibold text-slate-900">{{ number_format($e['score'], 1) }}<span class="text-base font-normal text-slate-400"> / 5</span></p>
                                <p class="text-xs text-slate-400">Average score</p>
                            </div>
                        @endif
                        @if ($e['pdfUrl'])
                            <a href="{{ $e['pdfUrl'] }}" target="_blank"
                               class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                {{ $e['signed'] ? 'Open signed PDF' : 'Download PDF' }}
                            </a>
                        @endif
                    </div>
                </header>

                <div class="grid grid-cols-1 gap-6 p-6 lg:grid-cols-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Ratings</h3>
                        <ul class="mt-3 space-y-3">
                            @forelse ($e['ratings'] as $r)
                                <li>
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="text-slate-600">{{ $r['label'] }}</span>
                                        <span class="font-semibold text-slate-900">{{ $r['value'] }} / 5</span>
                                    </div>
                                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full bg-blue-600" style="width: {{ max(0, min(5, $r['value'])) * 20 }}%"></div>
                                    </div>
                                </li>
                            @empty
                                <li class="text-sm text-slate-400">No ratings were recorded.</li>
                            @endforelse
                        </ul>
                        <p class="mt-3 text-xs text-slate-400">1 = Needs improvement &middot; 3 = Meets expectations &middot; 5 = Outstanding</p>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900">Would the supervisor hire you?</h3>
                            <p class="mt-2 text-sm text-slate-600">{{ $e['recommend'] ?? '—' }}</p>
                        </div>
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900">Supervisor comments</h3>
                            <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $e['comment'] ?: 'No comments were added.' }}</p>
                        </div>
                    </div>
                </div>
            </section>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                <p class="text-base font-semibold text-slate-900">No evaluations yet</p>
                <p class="mt-1 text-sm text-slate-500">Your company supervisor's evaluation will appear here once it has been submitted.</p>
            </div>
        @endforelse
    </div>

</x-layouts.app>

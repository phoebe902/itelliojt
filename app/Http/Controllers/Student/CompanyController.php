<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Company;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    use ResolvesStudent;

    private const TONES = [
        'bg-violet-50 text-violet-600', 'bg-emerald-50 text-emerald-600', 'bg-amber-50 text-amber-600',
        'bg-rose-50 text-rose-600', 'bg-cyan-50 text-cyan-600', 'bg-indigo-50 text-indigo-600',
    ];

    public function index()
    {
        $student = $this->student();
        $mine    = Application::where('student_id', $student->id)->pluck('status', 'company_id');

        $myApplications = Application::with('company:id,name')
            ->where('student_id', $student->id)
            ->latest('id')->get()
            ->map(fn ($a) => [
                'company' => $a->company?->name ?? 'Company removed',
                'status'  => $a->status ?: 'pending',
                'sent'    => $a->created_at->format('M d, Y'),
                'decided' => $a->decided_at?->format('M d, Y'),
            ])->values()->all();

        $college   = $student->program?->college_id;

        // What earlier interns said, newest first (shown without names)
        $reviews = \App\Models\CompanyRating::query()->latest('id')->get(['company_id', 'score', 'comment', 'batch', 'created_at'])->groupBy('company_id');

        $companies = Company::withCount('students')->where('is_active', true)
            ->when($college, fn ($q) => $q->whereHas('colleges', fn ($c) => $c->where('colleges.id', $college)))
            ->orderBy('name')->get()
            ->values()->map(fn (Company $c, int $i) => [
                'id'       => $c->id,
                'initials' => $c->initials,
                'tone'     => self::TONES[$i % count(self::TONES)],
                'name'     => $c->name,
                'industry' => $c->industry ?? '—',
                'city'     => $c->city ?? '—',
                'mode'     => $c->work_mode ?: 'On-site',
                'rating'   => (float) ($c->rating ?? 0),
                'ratingCount' => $reviews->get($c->id, collect())->count(),
                'reviews'  => $reviews->get($c->id, collect())->filter(fn ($r) => filled($r->comment))->take(5)->map(fn ($r) => [
                    'score' => (int) $r->score, 'comment' => $r->comment, 'when' => $r->batch ?: $r->created_at->format('M Y'),
                ])->values()->all(),
                'slots'    => max(0, $c->capacity - $c->students_count),
                'about'    => $c->about ?: 'This company has not added a description yet.',
                'focus'    => $c->focus ?? [],
                'applied'  => $mine[$c->id] ?? null,
            ])->all();

        return view('students.companies.index', [
            'companies'    => $companies,
            'modes'        => ['All work modes', 'On-site', 'Hybrid', 'Remote'],
            'totalSlots'   => collect($companies)->sum('slots'),
            'myApplications' => $myApplications,
            'pendingCount' => $mine->filter(fn ($s) => $s === 'pending')->count(),
            'placedAt'     => $student->company_id ? $student->company?->name : null,   // once assigned, the Apply buttons go away
        ]);
    }

    public function apply(Request $request, Company $company)
    {
        $student = $this->student();

        if ($student->company_id) {
            return response()->json(['message' => 'You are already assigned to a company, so you cannot apply to another one.'], 422);
        }

        $request->validate([
            'intent'  => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'letter'  => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'message' => ['nullable', 'string', 'max:600'],
        ], ['intent.required' => 'Please upload both required documents.', 'letter.required' => 'Please upload both required documents.']);

        $college = $student->program?->college_id;
        if ($college && ! $company->colleges()->where('colleges.id', $college)->exists()) {
            return response()->json(['message' => 'This company is not a partner of your college.'], 422);
        }

        if (Application::where(['student_id' => $student->id, 'company_id' => $company->id])->exists()) {
            return response()->json(['message' => 'You have already applied to this company.'], 422);
        }

        if ($company->students()->count() >= $company->capacity) {
            return response()->json(['message' => 'This company has no open slots.'], 422);
        }

        Application::create([
            'student_id'  => $student->id,
            'company_id'  => $company->id,
            'message'     => $request->input('message'),
            'intent_path' => \App\Support\Files::store($request->file('intent'), "applications/{$student->id}"),
            'letter_path' => \App\Support\Files::store($request->file('letter'), "applications/{$student->id}"),
        ]);

        return response()->json(['ok' => true]);
    }
}

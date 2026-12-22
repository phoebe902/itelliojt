<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Student;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function index(Request $request){
            $industry = trim((string)$request->query('industry'));
            $search   = trim((string)$request->query('search'));

            // Companies are sorted per college: coordinators open on their own college, everyone can switch
            $user      = $request->user();
            $colleges  = \App\Models\College::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
            $collegeId = $request->query('college', $user->college_id && $user->role === \App\Enums\UserRole::Coordinator ? (string) $user->college_id : 'all');
            $collegeId = $colleges->contains('id', (int) $collegeId) ? (int) $collegeId : null;

            $company = Company::query()
            ->with('colleges:id,code')
            ->withCount(['students', 'ratings'])
            ->when($collegeId, fn ($q) => $q->whereHas('colleges', fn ($c) => $c->where('colleges.id', $collegeId)))
            ->where('is_active', true)
            ->when($industry, fn ($q) => $q->where('industry', $industry))
            ->when($search, function ($q) use ($search) {
                foreach (preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) as $word) {
                    $like = '%' . addcslashes($word, '%_\\') . '%';
                    $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('industry', 'like', $like)
                        ->orWhere('city', 'like', $like)->orWhere('supervisor_name', 'like', $like)
                        ->orWhere('contact_email', 'like', $like)->orWhere('address', 'like', $like));
                }
            })
            ->orderBy('id')
            ->paginate(9)
            ->withQueryString();

            $active = Company::where('is_active', true);
            $capacity=(clone $active)->sum('capacity');
            $filled = Student::whereNotNull('company_id')->count();
            $rated  = (clone $active)->whereNotNull('rating');
            $rating = $rated->count() ? (float) $rated->avg('rating') : null;   // null until a company has a rating

            $stats = [
                'capacity' => $capacity,
                'filled' => $filled,
                'open' => max(0, $capacity - $filled),
                'percent' => $capacity>0 ? min(100, (int) round($filled/$capacity *100)):0,
                'partners'=> (clone $active)->count(),
                'added' => (clone $active)-> where('created_at', '>=', now()->subMonths(6))->count(),
                'rating' => $rating === null ? '—' : number_format($rating, 1),
                'ratingNote' => match(true){
                    $rating === null => 'No ratings entered yet',
                    $rating >= 4.5 => 'Excellent network health',
                    $rating >= 4.0 => 'Healthy network',
                    default => 'Needs attention',
                },
            

            ];

            return view('companies.index',[
                'companies' => $company,
                'stats' => $stats,
                'industry' => $industry,
                'search' => $search,
                'colleges' => $colleges,
                'collegeId' => $collegeId,
                // Only industries that have a partner in the chosen college, so picking one never shows an empty page
                'industries' => Company::whereNotNull('industry')->where('industry', '!=', '')->where('is_active', true)
                    ->when($collegeId, fn ($q) => $q->whereHas('colleges', fn ($c) => $c->where('colleges.id', $collegeId)))
                    ->distinct()->orderBy('industry')->pluck('industry'),

            ]);



    }
    /** Everything about one partner company: contact, agreement, partner colleges, the supervisors and the interns placed there */
    public function show(Request $request, Company $company)
    {
        $user = $request->user();
        $company->load(['colleges:id,code,name'])->loadCount(['students', 'ratings']);

        // Interns are already limited to the coordinator's college; a faculty supervisor sees only the interns they follow
        $interns = $company->students()->with('program:id,code', 'faculty:id,first_name,last_name')
            ->when($user->role === \App\Enums\UserRole::FacultySupervisor, fn ($q) => $q->where('faculty_id', $user->id))
            ->orderBy('last_name')->orderBy('first_name')->get();

        $faculty = $company->faculty()->where('status', 'active')
            ->when($user->college_id && $user->role !== \App\Enums\UserRole::Administrator, fn ($q) => $q->where('college_id', $user->college_id))
            ->orderBy('last_name')->get();

        $contacts = \App\Models\User::where('role', \App\Enums\UserRole::CompanySupervisor->value)->where('company_id', $company->id)
            ->where('status', 'active')->orderBy('last_name')->get();

        return view('companies.show', compact('company', 'interns', 'faculty', 'contacts'));
    }

    /** What interns said about a company, from this semester and earlier batches. Comments are shown without names. */
    public function ratings(Company $company)
    {
        $ratings = $company->ratings()->latest('id')->get();

        return view('companies.ratings', [
            'company' => $company,
            'ratings' => $ratings,
            'average' => $ratings->count() ? round($ratings->avg('score'), 1) : null,
            'counts'  => collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($n) => [$n => $ratings->where('score', $n)->count()]),
        ]);
    }

    public function create()
{
    return view('companies.form', [
        'company'    => new Company(['is_active' => true, 'capacity' => 5]),
        'industries' => $this->industries(),
        'colleges'   => \App\Models\College::orderBy('name')->get(['id', 'code', 'name']),
    ]);
}

public function store(Request $request)
{
    $company = Company::create($this->validated($request));
    $company->colleges()->sync($request->input('colleges', []));

    return redirect()->route('companies.index')->with('status', 'Partner company added.');
}

public function edit(Company $company)
{
    return view('companies.form', [
        'company'    => $company,
        'industries' => $this->industries(),
        'colleges'   => \App\Models\College::orderBy('name')->get(['id', 'code', 'name']),
    ]);
}

public function update(Request $request, Company $company)
{
    $company->update($this->validated($request));
    $company->colleges()->sync($request->input('colleges', []));

    return redirect()->route('companies.index')->with('status', "{$company->name} was updated.");
}

public function destroy(Company $company)
{
    if ($company->students()->exists()) {
        return back()->with('error', "{$company->name} still has interns placed. Reassign them first, or mark the company inactive instead.");
    }

    $company->delete();

    return redirect()->route('companies.index')->with('status', 'Partner company deleted.');
}

private function industries()
{
    return Company::whereNotNull('industry')->distinct()->orderBy('industry')->pluck('industry');
}

private function validated(Request $request): array
{
    $data = $request->validate([
        'name'            => ['required', 'string', 'max:120'],
        'industry'        => ['nullable', 'string', 'max:80'],
        'capacity'        => ['required', 'integer', 'min:0', 'max:500'],
        'supervisor_name' => ['nullable', 'string', 'max:120'],
        'contact_email'   => ['nullable', 'email', 'max:120'],
        'contact_phone'   => ['nullable', 'string', 'max:40'],
        'address'         => ['nullable', 'string', 'max:255'],
        'agreement_type'  => ['nullable', 'in:' . implode(',', Company::AGREEMENT_TYPES)],
        'agreement_start' => ['nullable', 'date'],
        'agreement_end'   => ['nullable', 'date', 'after_or_equal:agreement_start'],
        'partnership_notes' => ['nullable', 'string', 'max:2000'],
        'colleges'        => ['nullable', 'array'],
        'colleges.*'      => ['integer', 'exists:colleges,id'],
    ]);
    unset($data['colleges']);

    foreach (['contact_email', 'contact_phone', 'address', 'partnership_notes'] as $k) {
        $data[$k] = trim((string) ($data[$k] ?? '')) ?: null;
    }

    $data['is_active'] = $request->boolean('is_active');

    return $data;
}
}

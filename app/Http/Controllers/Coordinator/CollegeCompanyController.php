<?php

namespace App\Http\Controllers\Coordinator;

use App\Http\Controllers\Controller;
use App\Models\College;
use App\Models\Company;
use App\Models\Student;
use Illuminate\Http\Request;

/** A coordinator chooses which partner companies take interns from their college */
class CollegeCompanyController extends Controller
{
    private function college(Request $request): College
    {
        $college = $request->user()->college;

        abort_unless($college, 403, 'Your account is not assigned to a college yet. Ask the administrator to assign one.');

        return $college;
    }

    public function index(Request $request)
    {
        $college  = $this->college($request);
        $search   = trim((string) $request->query('search'));
        $assigned = $college->companies()->pluck('companies.id');

        // Interns of this college already placed at each company (Student is scoped to the coordinator's college)
        $placed = Student::whereNotNull('company_id')->selectRaw('company_id, count(*) as n')->groupBy('company_id')->pluck('n', 'company_id');

        $companies = Company::where('is_active', true)
            ->with('colleges:id,code')
            ->when($search, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('industry', 'like', "%{$search}%")->orWhere('city', 'like', "%{$search}%")))
            ->orderBy('name')->get()
            ->map(function (Company $c) use ($assigned, $placed) {
                $c->is_partner = $assigned->contains($c->id);
                $c->placed     = (int) ($placed[$c->id] ?? 0);

                return $c;
            })
            ->sortBy([['is_partner', 'desc'], ['name', 'asc']])->values();

        return view('coordinator.college.companies', [
            'college'   => $college,
            'companies' => $companies,
            'search'    => $search,
        ]);
    }

    /** Add or remove one company from the college's partner list */
    public function toggle(Request $request, Company $company)
    {
        $college = $this->college($request);

        if ($college->companies()->where('companies.id', $company->id)->exists()) {
            if (Student::where('company_id', $company->id)->exists()) {
                return back()->with('error', "{$company->name} still has {$college->code} interns placed. Move them first, then remove the company.");
            }
            $college->companies()->detach($company->id);

            return back()->with('status', "{$company->name} removed from {$college->code} partners.");
        }

        abort_unless($company->is_active, 404);
        $college->companies()->attach($company->id);

        return back()->with('status', "{$company->name} is now a partner for {$college->code}.");
    }
}

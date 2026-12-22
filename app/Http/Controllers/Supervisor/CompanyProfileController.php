<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** A company supervisor keeps their own company's profile up to date (what interns see, and the DTR signatory) */
class CompanyProfileController extends Controller
{
    use ResolvesCompany;

    public const MODES = ['On-site', 'Hybrid', 'Remote'];

    public function edit()
    {
        $company = $this->company();

        return view('supervisor.company.edit', [
            'company' => $company, 'modes' => self::MODES,
            'placed'  => $company->students()->count(),
            'open'    => max(0, (int) $company->capacity - $company->students()->count()),
        ]);
    }

    public function update(Request $request)
    {
        $company = $this->company();

        $data = $request->validate([
            'name'            => ['required', 'string', 'max:120'],
            'industry'        => ['nullable', 'string', 'max:80'],
            'city'            => ['nullable', 'string', 'max:80'],
            'work_mode'       => ['required', 'in:' . implode(',', self::MODES)],
            'about'           => ['nullable', 'string', 'max:1000'],
            'focus'           => ['nullable', 'string', 'max:300'],
            'supervisor_name' => ['nullable', 'string', 'max:120'],
            'contact_email'   => ['nullable', 'email', 'max:120'],
            'contact_phone'   => ['nullable', 'string', 'max:40'],
            'address'         => ['nullable', 'string', 'max:255'],
            'open_slots'      => ['required', 'integer', 'min:0', 'max:500'],
        ], ['open_slots.required' => 'Enter how many more interns you can take (0 if none).']);

        // The supervisor types how many places are still open; the total is those plus the interns already placed here
        $data['capacity'] = $company->students()->count() + (int) $data['open_slots'];
        unset($data['open_slots']);

        // "Web Development, UI/UX" -> ["Web Development", "UI/UX"] (at most 8 tags)
        $data['focus'] = collect(explode(',', (string) ($data['focus'] ?? '')))
            ->map(fn ($t) => trim($t))->filter()->unique()->take(8)->values()->all();

        foreach (['industry', 'city', 'about', 'supervisor_name', 'contact_email', 'contact_phone', 'address'] as $k) {
            $data[$k] = trim((string) ($data[$k] ?? '')) ?: null;
        }

        $company->update($data);

        return back()->with('status', 'Company profile saved. ' . ($company->capacity - $company->students()->count()) . ' open slot(s) are now shown to students.');
    }
}

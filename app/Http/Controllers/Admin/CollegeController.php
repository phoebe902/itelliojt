<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\College;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CollegeController extends Controller
{
    public function index()
    {
        return view('admin.colleges.index', [
            'colleges' => College::with(['staff:id,first_name,last_name,role,college_id'])
                ->withCount('programs')->orderBy('name')->get()
                ->each(fn ($c) => $c->students_total = $c->students()->count()),
            // coordinators that could be assigned
            'staff'    => User::where('role', UserRole::Coordinator->value)
                ->where('status', 'active')->orderBy('last_name')->get(['id', 'first_name', 'last_name', 'role', 'college_id']),
            'unassigned'   => User::where('role', UserRole::Coordinator->value)->where('status', 'active')->whereNull('college_id')->count(),
            'defaultHours' => (int) Setting::get('default_hours', 486),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $college = College::create($data['college']);
        $this->assign($college, $data['staff']);

        return back()->with('status', "{$college->name} was added.");
    }

    public function update(Request $request, College $college)
    {
        $data = $this->validated($request, $college);
        $college->update($data['college']);
        $this->assign($college, $data['staff']);

        $moved = 0;
        if ($request->boolean('apply_to_students')) {
            // programs with their own figure keep it; everyone else follows the college
            $moved = \App\Models\Student::withoutGlobalScopes()->whereNull('completed_at')
                ->whereIn('program_id', $college->programs()->whereNull('required_hours')->pluck('id'))
                ->update(['required_hours' => $college->required_hours]);
        }

        return back()->with('status', "{$college->name} was updated." . ($moved ? " {$moved} current student(s) now require {$college->required_hours} hours." : ''));
    }

    public function destroy(College $college)
    {
        if ($college->programs()->exists()) {
            return back()->with('error', "{$college->code} still has programs. Move or delete them first.");
        }

        $college->delete();

        return back()->with('status', "{$college->name} was deleted.");
    }

    private function validated(Request $request, ?College $college = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code'           => ['required', 'string', 'max:20', Rule::unique('colleges', 'code')->ignore($college)],
            'name'           => ['required', 'string', 'max:160'],
            'required_hours' => ['required', 'integer', 'min:1', 'max:2000'],
            'staff'          => ['nullable', 'array'],
            'staff.*'        => [Rule::exists('users', 'id')->where('role', UserRole::Coordinator->value)],
        ]);

        return [
            'college' => ['code' => $data['code'], 'name' => $data['name'], 'required_hours' => $data['required_hours'], 'is_active' => $request->boolean('is_active')],
            'staff'   => $data['staff'] ?? [],
        ];
    }

    /** Make exactly these coordinators belong to the college */
    private function assign(College $college, array $ids): void
    {
        User::where('college_id', $college->id)->whereNotIn('id', $ids)->update(['college_id' => null]);
        User::whereIn('id', $ids)->update(['college_id' => $college->id]);
        $college->programs()->each(fn ($p) => $p->save());   // keeps each program's legacy department text in step
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\College;
use App\Models\Program;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProgramController extends Controller
{
    public function index(Request $request)
    {
        $colleges  = College::orderBy('name')->get(['id', 'code', 'name', 'required_hours']);
        $collegeId = $colleges->contains('id', (int) $request->query('college')) ? (int) $request->query('college') : null;

        return view('admin.programs.index', [
            'programs'     => Program::with(['college', 'faculty:id,first_name,last_name'])->withCount('students')
                ->when($collegeId, fn ($q) => $q->where('college_id', $collegeId))->orderBy('code')->paginate(10)->withQueryString(),
            'colleges'     => $colleges,
            'collegeId'    => $collegeId,
            'totalPrograms' => Program::count(),
            'faculty'      => User::where('role', UserRole::FacultySupervisor->value)->where('status', 'active')->orderBy('last_name')->get(['id', 'first_name', 'last_name']),
            'defaultHours' => (int) Setting::get('default_hours', 486),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $program = Program::create($data['program']);
        $program->faculty()->sync($data['faculty']);

        return back()->with('status', 'Program added.');
    }

    public function update(Request $request, Program $program)
    {
        $data = $this->validated($request, $program);
        $program->update($data['program']);
        $program->faculty()->sync($data['faculty']);

        $moved = 0;
        if ($request->boolean('apply_to_students')) {
            $moved = $program->students()->whereNull('completed_at')->update(['required_hours' => $program->fresh('college')->hours]);
        }

        return back()->with('status', "{$program->code} was updated." . ($moved ? " {$moved} current student(s) now require {$program->fresh('college')->hours} hours." : ''));
    }

    public function destroy(Program $program)
    {
        if ($program->students()->withoutGlobalScopes()->exists()) {
            return back()->with('error', "{$program->code} still has students. Reassign them first, or mark the program inactive instead.");
        }

        $program->delete();

        return back()->with('status', "{$program->code} was deleted.");
    }

    private function validated(Request $request, ?Program $program = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code'           => ['required', 'string', 'max:20', Rule::unique('programs', 'code')->ignore($program)],
            'name'           => ['required', 'string', 'max:160'],
            'college_id'     => ['required', 'exists:colleges,id'],
            'required_hours' => ['nullable', 'integer', 'min:1', 'max:2000'],   // blank = the college's hours
            'faculty'        => ['nullable', 'array'],
            'faculty.*'      => [Rule::exists('users', 'id')->where('role', UserRole::FacultySupervisor->value)],
        ]);

        return [
            'program' => [
                'code' => $data['code'], 'name' => $data['name'], 'college_id' => $data['college_id'],
                'required_hours' => $data['required_hours'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ],
            'faculty' => $data['faculty'] ?? [],
        ];
    }
}

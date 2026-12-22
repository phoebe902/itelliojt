<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\Requirement;
use App\Models\Setting;
use App\Support\RequirementSchedule;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use App\Enums\RiskLevel;
use App\Models\Student;
use App\Enums\UserRole;

class StudentController extends Controller
{
    // Whitelisted sort options (label shown in UI + SQL expression)
    private const SORTS = [
        'risk'     => ['label' => 'Risk level',     'sql' => "CASE risk_level WHEN 'high' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END"],
        'name'     => ['label' => 'Name',           'sql' => 'last_name'],
        'progress' => ['label' => 'OJT progress',   'sql' => 'rendered_hours / NULLIF(required_hours, 0)'],
        'hours'    => ['label' => 'Hours rendered', 'sql' => 'rendered_hours'],
    ];

    private const PER_PAGE = [10, 25, 50];

    /** Every filter the list understands, applied to a Student query (used by the page, the export and "select all") */
    private function filtered(Request $request)
    {
        $risk    = RiskLevel::tryFrom((string) $request->query('risk'));
        $search  = trim((string) $request->query('search'));
        $college = (int) $request->query('college');
        $program = (int) $request->query('program');
        $faculty = (string) $request->query('faculty');     // user id, or "none"
        $company = (string) $request->query('company');     // company id, or "none" (unplaced)
        $account = (string) $request->query('account');     // "yes" | "no"

        $registered = \App\Models\User::where('role', UserRole::Student->value)->whereNotNull('student_number')->select('student_number');

        return Student::query()
            ->with(['company', 'program.college'])
            ->search($search)
            ->when($risk, fn ($q) => $q->where('risk_level', $risk))
            ->when($college, fn ($q) => $q->whereIn('program_id', Program::where('college_id', $college)->select('id')))
            ->when($program, fn ($q) => $q->where('program_id', $program))
            ->when($faculty === 'none', fn ($q) => $q->whereNull('faculty_id'))
            ->when(ctype_digit($faculty) && $faculty !== '', fn ($q) => $q->where('faculty_id', (int) $faculty))
            ->when($company === 'none', fn ($q) => $q->whereNull('company_id'))
            ->when(ctype_digit($company) && $company !== '', fn ($q) => $q->where('company_id', (int) $company))
            ->when($account === 'yes', fn ($q) => $q->whereIn('student_number', $registered))
            ->when($account === 'no', fn ($q) => $q->whereNotIn('student_number', $registered))
            // placed interns with no attendance log in the last 7 days (the dashboard's "not logging attendance" link)
            ->when($request->boolean('inactive'), fn ($q) => $q->whereNotNull('company_id')->whereNull('completed_at')
                ->whereDoesntHave('attendanceLogs', fn ($l) => $l->where('log_date', '>=', today()->subDays(7)->toDateString()))
                ->whereDoesntHave('placements', fn ($p) => $p->where('status', 'active')->where('start_date', '>', today()->subDays(7)->toDateString())));
    }

    public function index(Request $request)
    {
        $risk    = RiskLevel::tryFrom((string) $request->query('risk'));
        $search  = trim((string) $request->query('search'));
        $sort    = array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'risk';
        $dir     = $request->query('dir') === 'desc' ? 'desc' : 'asc';
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true) ? (int) $request->query('per_page') : 10;

        $students = $this->filtered($request)
            ->orderByRaw(self::SORTS[$sort]['sql'] . ' ' . $dir)
            ->orderBy('last_name')
            ->paginate($perPage)
            ->withQueryString();

        // Which students on this page already have a sign-in account
        $hasAccount = \App\Models\User::where('role', UserRole::Student->value)
            ->whereIn('student_number', $students->pluck('student_number'))->pluck('student_number')
            ->map(fn ($n) => mb_strtolower($n))->flip();

        // Counts for the summary strip + tabs, one query
        $counts = Student::query()
            ->selectRaw('risk_level, count(*) as total')
            ->groupBy('risk_level')
            ->pluck('total', 'risk_level');

        $college = \App\Models\Scopes\CollegeScope::collegeOf();

        return view('students.index', [
            'students'   => $students,
            'hasAccount' => $hasAccount,
            'counts'     => $counts,
            'total'      => $counts->sum(),
            'noAccount'  => Student::whereNotIn('student_number', \App\Models\User::where('role', UserRole::Student->value)->whereNotNull('student_number')->select('student_number'))->count(),
            'risk'       => $risk,
            'search'     => $search,
            'sort'       => $sort,
            'dir'        => $dir,
            'perPage'    => $perPage,
            'perPages'   => self::PER_PAGE,
            'sorts'      => collect(self::SORTS)->pluck('label'),
            'canManage'  => in_array($request->user()->role, [UserRole::Coordinator, UserRole::Administrator], true),
            'filters'    => [
                'colleges' => \App\Models\College::where('is_active', true)->when($college, fn ($q) => $q->whereKey($college))->orderBy('name')->get(['id', 'code', 'name']),
                'programs' => Program::where('is_active', true)->when($college, fn ($q) => $q->where('college_id', $college))->with('college:id,code')->orderBy('code')->get(['id', 'code', 'college_id']),
                'faculty'  => \App\Models\User::where('role', UserRole::FacultySupervisor->value)->where('status', 'active')->orderBy('last_name')->get(['id', 'first_name', 'last_name']),
                'companies' => \App\Models\Company::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }

    /** CSV of the current filter (including whether each student has an account yet) */
    public function export(Request $request)
    {
        $rows = $this->filtered($request)->with('faculty')->orderBy('last_name')->orderBy('first_name')->get();
        $registered = \App\Models\User::where('role', UserRole::Student->value)->whereNotNull('student_number')->pluck('student_number')->map(fn ($n) => mb_strtolower($n))->flip();

        return response()->streamDownload(function () use ($rows, $registered) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // so Excel reads UTF-8
            fputcsv($out, ['Student number', 'First name', 'Last name', 'College', 'Program', 'Company', 'Faculty supervisor', 'Required hours', 'Rendered hours', 'Progress %', 'Risk', 'Has account']);
            foreach ($rows as $s) {
                fputcsv($out, [
                    $s->student_number, $s->first_name, $s->last_name, $s->program?->college?->code, $s->program?->code,
                    $s->company?->name ?? 'Unplaced', $s->faculty?->full_name, $s->required_hours, $s->rendered_hours, $s->progress,
                    $s->risk_level->label(), $registered->has(mb_strtolower($s->student_number)) ? 'Yes' : 'No',
                ]);
            }
            fclose($out);
        }, 'students-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Change several students at once: supervisor, program or removal */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action'     => ['required', Rule::in(['faculty', 'program', 'delete'])],
            'ids'        => ['required', 'array', 'min:1', 'max:500'],
            'ids.*'      => ['integer'],
            'faculty_id' => ['nullable', Rule::exists('users', 'id')->where('role', UserRole::FacultySupervisor->value)],
            'program_id' => ['nullable', Rule::exists('programs', 'id')],
        ], ['ids.required' => 'Select at least one student first.']);

        $students = Student::whereIn('id', $data['ids'])->get();   // already limited to the coordinator's college
        $n        = $students->count();

        if ($data['action'] === 'delete') {
            $students->each->delete();

            return back()->with('status', "{$n} " . \Illuminate\Support\Str::plural('student', $n) . ' removed.');
        }

        if ($data['action'] === 'program') {
            $program = Program::findOrFail($data['program_id'] ?? 0);
            $college = \App\Models\Scopes\CollegeScope::collegeOf();
            abort_if($college && $program->college_id !== $college, 403);

            $students->each(fn (Student $s) => $s->update(['program_id' => $program->id]));

            return back()->with('status', "{$n} " . \Illuminate\Support\Str::plural('student', $n) . " moved to {$program->code}. Required hours were not changed.");
        }

        // faculty: empty value removes the supervisor
        if (empty($data['faculty_id'])) {
            $students->each->update(['faculty_id' => null]);

            return back()->with('status', "Supervisor removed from {$n} " . \Illuminate\Support\Str::plural('student', $n) . '.');
        }

        $handled = \Illuminate\Support\Facades\DB::table('company_user')->where('user_id', $data['faculty_id'])->pluck('company_id');
        [$ok, $skipped] = $students->partition(fn (Student $s) => $s->company_id && $handled->contains($s->company_id));
        $ok->each->update(['faculty_id' => $data['faculty_id']]);

        $msg = "{$ok->count()} assigned.";
        if ($skipped->isNotEmpty()) {
            $msg .= " {$skipped->count()} skipped because they are not placed at a company this supervisor follows.";
        }

        return back()->with($ok->isEmpty() ? 'error' : 'status', $msg);
    }

    public function create()
{
    $data = $this->formData(new Student(['required_hours' => (int) Setting::get('default_hours', 486)]));
    $only = $data['programs']->count() === 1 ? $data['programs']->first() : null;   // a college with one program: preselect it
    if ($only) {
        $data['student']->program_id = $only->id;
        $data['student']->required_hours = $only->hours;
    }

    return view('students.form', $data);
}

public function store(Request $request)
{
    $student = Student::create($this->validated($request));

    return redirect()->route('students.show', $student)->with('status', "{$student->full_name} was added.");
}

public function show(Student $student)
{
    $user = request()-> user();
    if ($user->role === UserRole::FacultySupervisor){
        abort_unless($student->faculty_id===$user->id,403);
    }
    $student->load(['company', 'program', 'faculty', 'placements.company']);

    $placement   = $student->placements->firstWhere('status', 'active');
    $submissions = $student->submissions()->get();

    // Requirement checklist grouped by phase; recurring items list each due period
    $checklist = Requirement::forProgram($student->program_id)->orderBy('sort_order')->get()
        ->groupBy('phase')
        ->map(fn ($group) => $group->map(function ($req) use ($submissions, $placement) {
            $mine = $submissions->where('requirement_id', $req->id)->keyBy('period');

            $items = $req->recurrence === 'none'
                ? [['period' => '', 'label' => null, 'submission' => $mine->get('')]]
                : collect(RequirementSchedule::periods($req, $placement?->start_date))
                    ->take(-8)   // the 8 most recent due periods
                    ->map(fn ($p) => [
                        'period'     => $p,
                        'label'      => RequirementSchedule::label($req, $p),
                        'submission' => $mine->get($p),
                    ])->values()->all();

            return ['requirement' => $req, 'items' => $items];
        }));

    return view('students.show', [
        'student'     => $student,
        'placement'   => $placement,
        'checklist'   => $checklist,
        'evaluations' => $student->evaluations()->orderByDesc('submitted_on')->get(),
        'notes'       => $student->notes()->with('author')->latest()->get(),
        // why the student is flagged, how that changed since last week, and the plan under way
        'riskInfo'    => app(\App\Support\ProgressForecast::class)->forStudent($student),
        'riskTrend'   => \App\Models\RiskSnapshot::trend(
            \App\Models\RiskSnapshot::latestFor([$student->id])->get($student->id),
            \App\Models\RiskSnapshot::weekAgoFor([$student->id])->get($student->id),
        ),
        'plan'        => $student->actionPlans()->with('items')->first(),
    ]);
}

public function edit(Student $student)
{
    return view('students.form', $this->formData($student));
}

public function update(Request $request, Student $student)
{
    $student->update($this->validated($request, $student));

    return redirect()->route('students.show', $student)->with('status', 'Student updated.');
}

public function destroy(Student $student)
{
    $student->delete();

    return redirect()->route('students.index')->with('status', "{$student->full_name} was removed.");
}
private function formData(Student $student): array
{
    $college  = \App\Models\Scopes\CollegeScope::collegeOf();
    $programs = Program::with(['college:id,code,name,required_hours', 'faculty:id'])
        ->where('is_active', true)
        ->when($college, fn ($q) => $q->where('college_id', $college))
        ->orderBy('code')->get();

    return [
        'student'  => $student,
        'programs' => $programs,
        'colleges' => \App\Models\College::where('is_active', true)->when($college, fn ($q) => $q->whereKey($college))->orderBy('name')->get(['id', 'code', 'name']),
        // program id => OJT hours that apply, and the faculty supervisors who handle it
        'programMeta' => $programs->mapWithKeys(fn ($p) => [$p->id => ['hours' => $p->hours, 'college' => $p->college_id]]),
        'faculty'  => \App\Models\User::where('role', UserRole::FacultySupervisor->value)
            ->where('status', 'active')->orderBy('last_name')->get(),
    ];
}

private function validated(Request $request, ?Student $student = null): array
{
    $college = \App\Models\Scopes\CollegeScope::collegeOf();

    $data = $request->validate([
        'student_number' => ['required', 'string', 'max:30', new \App\Rules\UniqueIgnoringCase('students', 'student_number', $student, 'A student with that student number already exists.')],
        'first_name'     => ['required', 'string', 'max:60'],
        'last_name'      => ['required', 'string', 'max:60'],
        'program_id'     => ['required', Rule::exists('programs', 'id')->when($college, fn ($r) => $r->where('college_id', $college))],
        'required_hours' => ['required', 'integer', 'min:1', 'max:2000'],
    ], ['program_id.required' => 'Choose the student\'s program. It decides the college and the OJT hours.']);

    return $data;
}
}

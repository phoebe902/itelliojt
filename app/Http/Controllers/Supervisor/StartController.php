<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLog;
use App\Models\Placement;
use Illuminate\Http\Request;

/** The company supervisor sets each intern's start date; the intern's attendance logs open on that date */
class StartController extends Controller
{
    use ResolvesCompany;

    public function index()
    {
        $interns = $this->interns()->with('program')->orderBy('last_name')->get();
        $placements = Placement::withoutGlobalScopes()->active()->whereIn('student_id', $interns->pluck('id'))->latest('id')->get()->unique('student_id')->keyBy('student_id');
        $logged = AttendanceLog::whereIn('student_id', $interns->pluck('id'))->distinct()->pluck('student_id')->flip();

        $rows = $interns->map(function ($s) use ($placements, $logged) {
            $p = $placements->get($s->id);
            $state = ! $p || $p->awaiting_start ? 'awaiting' : ($p->start_date && $p->start_date->gt(today()) ? 'scheduled' : 'open');

            return ['student' => $s, 'placement' => $p, 'state' => $state, 'hasLogs' => $logged->has($s->id)];
        })->sortBy(fn ($r) => ['awaiting' => 0, 'scheduled' => 1, 'open' => 2][$r['state']])->values();

        return view('supervisor.starts.index', ['rows' => $rows, 'waiting' => $rows->where('state', 'awaiting')->count()]);
    }

    public function store(Request $request, int $student)
    {
        $intern = $this->interns()->findOrFail($student);

        $data = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:' . today()->subDays(60)->toDateString(), 'before_or_equal:' . today()->addDays(120)->toDateString()],
        ], ['start_date.required' => 'Pick the date the intern starts.', 'start_date.after_or_equal' => 'The start date cannot be more than 60 days ago.', 'start_date.before_or_equal' => 'The start date cannot be more than 120 days ahead.']);

        $placement = Placement::withoutGlobalScopes()->active()->where('student_id', $intern->id)->latest('id')->first()
            ?? new Placement(['student_id' => $intern->id, 'company_id' => $intern->company_id, 'status' => 'active']);

        // Once there are logs, moving the start date would leave them outside the placement
        $changing = $placement->exists && ! $placement->awaiting_start && $placement->start_date?->toDateString() !== $data['start_date'];
        if ($changing && AttendanceLog::where('student_id', $intern->id)->exists()) {
            return back()->with('error', "{$intern->full_name} already has attendance logs, so the start date can no longer be changed.");
        }

        $placement->fill([
            'start_date'        => $data['start_date'],
            'awaiting_start'    => false,
            'logs_activated_at' => $placement->logs_activated_at ?? now(),
            'activated_by'      => $request->user()->id,
        ])->save();

        $opens = $data['start_date'] <= today()->toDateString() ? 'Their attendance logs are open now.' : 'Their attendance logs open on that day.';

        return back()->with('status', "{$intern->full_name} starts on " . \Illuminate\Support\Carbon::parse($data['start_date'])->format('M j, Y') . ". {$opens}");
    }
}

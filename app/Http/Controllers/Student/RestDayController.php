<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Placement;
use App\Models\RestDayRequest;
use App\Support\WorkCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** An intern who is behind schedule asks to work on a weekend or holiday */
class RestDayController extends Controller
{
    use ResolvesStudent;

    public function store(Request $request)
    {
        $student = $this->student();

        $data = $request->validate([
            'work_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:' . today()->addDays(30)->toDateString()],
            'reason'    => ['required', 'string', 'max:300'],
        ], [
            'work_date.after_or_equal'  => 'Pick today or a later day.',
            'work_date.before_or_equal' => 'You can ask up to 30 days ahead.',
        ]);

        $date = Carbon::parse($data['work_date'])->startOfDay();

        if ($why = WorkCalendar::whyCannotRequest($student)) {
            return back()->withErrors(['work_date' => $why], 'rest')->withInput();
        }
        if (WorkCalendar::isWorkday($date)) {
            return back()->withErrors(['work_date' => $date->format('M j') . ' is a regular duty day. Just clock in as usual.'], 'rest')->withInput();
        }

        $placement = Placement::active()->where('student_id', $student->id)->first();
        if ($placement && ($date->lt(Carbon::parse($placement->start_date)) || ($placement->end_date && $date->gt($placement->end_date)))) {
            return back()->withErrors(['work_date' => 'That day is outside your placement dates.'], 'rest')->withInput();
        }

        $exists = RestDayRequest::where('student_id', $student->id)->whereDate('work_date', $date)->whereIn('status', ['pending', 'approved'])->exists();
        if ($exists) {
            return back()->withErrors(['work_date' => 'You already have a request for that day.'], 'rest')->withInput();
        }

        RestDayRequest::create([
            'student_id' => $student->id,
            'work_date'  => $date->toDateString(),
            'reason'     => $data['reason'],
            'risk_level' => WorkCalendar::level($student),
        ]);

        return back()->with('status', 'Request sent to your supervisor. You can clock in on ' . $date->format('M j') . ' once it is approved.');
    }

    public function destroy(RestDayRequest $restDay)
    {
        abort_unless($restDay->student_id === $this->student()->id, 403);
        abort_unless($restDay->status === 'pending', 422, 'Only a request that is still waiting can be withdrawn.');

        $restDay->delete();

        return back()->with('status', 'Request withdrawn.');
    }
}

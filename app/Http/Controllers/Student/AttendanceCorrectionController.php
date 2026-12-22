<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use Illuminate\Http\Request;

class AttendanceCorrectionController extends Controller
{
    use ResolvesStudent;

    public function store(Request $request)
    {
        $student = $this->student();
        abort_unless($student->company_id, 422, 'You need a placement before you can request a correction.');

        $data = $request->validateWithBag('correction', [
            'log_date' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:' . today()->subDays(14)->toDateString()],
            'time_in'  => ['required', 'date_format:H:i'],
            'time_out' => ['required', 'date_format:H:i', 'after:time_in'],
            'reason'   => ['required', 'string', 'max:500'],
        ]);

        if (AttendanceCorrection::where('student_id', $student->id)->whereDate('log_date', $data['log_date'])->where('status', 'pending')->exists()) {
            return back()->withErrors(['log_date' => 'You already have a pending request for that day.'], 'correction')->withInput();
        }

        AttendanceCorrection::create($data + ['student_id' => $student->id]);

        return back()->with('status', 'Correction request sent to your supervisor.');
    }
}

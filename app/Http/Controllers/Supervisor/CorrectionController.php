<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CorrectionController extends Controller
{
    use ResolvesCompany;

    private const LATE_AFTER = '08:15';

    public function index()
    {
        $base = AttendanceCorrection::with('student')->whereIn('student_id', $this->interns()->select('id'));

        return view('supervisor.corrections.index', [
            'pending' => (clone $base)->where('status', 'pending')->oldest()->get(),
            'history' => (clone $base)->where('status', '!=', 'pending')->latest('decided_at')->limit(15)->get(),
        ]);
    }

    public function decide(Request $request, AttendanceCorrection $correction)
    {
        abort_unless($this->interns()->whereKey($correction->student_id)->exists(), 403);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'response' => ['nullable', 'string', 'max:300'],
        ]);

        if ($correction->status !== 'pending') {
            return back()->with('error', 'That request was already answered.');
        }

        if ($data['decision'] === 'approved') {
            $in    = Carbon::parse($correction->time_in);
            $out   = Carbon::parse($correction->time_out);
            $hours = round($in->diffInMinutes($out) / 60, 1);

            // Same rules as clocking: a long lunch is not counted on a full day
            AttendanceLog::updateOrCreate(
                ['student_id' => $correction->student_id, 'log_date' => $correction->log_date->toDateString()],
                [
                    'time_in'     => $in->format('H:i:s'),
                    'time_out'    => $out->format('H:i:s'),
                    'hours'       => min(12, $hours >= 5 ? $hours - 1 : $hours),
                    'status'      => $in->format('H:i') > self::LATE_AFTER ? 'late' : 'present',
                    'verified_at' => now(),
                    'verified_by' => $request->user()->id,
                    'is_flagged'  => false,
                ],
            );
        }

        if ($data['decision'] === 'approved') {
            app(\App\Support\ProgressForecast::class)->refresh($correction->student);
        }

        $correction->update([
            'status' => $data['decision'], 'response' => $data['response'] ?? null,
            'decided_by' => $request->user()->id, 'decided_at' => now(),
        ]);

        return back()->with('status', $data['decision'] === 'approved' ? 'Correction approved and the log was updated.' : 'Correction declined.');
    }
}

<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLog;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    use ResolvesCompany;

    public function index()
    {
        $interns = $this->interns()->with('program')->orderBy('last_name')->get();

        $entries = AttendanceLog::with('student.program')->whereIn('student_id', $interns->pluck('id'))
            ->orderByDesc('log_date')->orderBy('student_id')->limit(80)->get()
            ->map(fn (AttendanceLog $l) => [
                'id'       => $l->id,
                'name'     => $l->student->full_name,
                'initials' => $l->student->initials,
                'tone'     => $this->toneFor($l->student),
                'program'  => $l->student->program?->code ?? '—',
                'date'     => $l->log_date->format('D, M j'),
                'in'       => $l->time_in ? \Illuminate\Support\Carbon::parse($l->time_in)->format('g:i A') : '—',
                'out'      => $l->time_out ? \Illuminate\Support\Carbon::parse($l->time_out)->format('g:i A') : '—',
                'hours'    => number_format((float) $l->hours, 1),
                'status'   => ucfirst($l->status ?: 'present'),
                'state'    => $l->verified_at ? 'verified' : ($l->is_flagged ? 'flagged' : 'pending'),
            ])->all();

        $weekHours = $interns->map(fn ($s) => [
            'name'  => $s->full_name,
            'hours' => (float) AttendanceLog::where('student_id', $s->id)
                ->whereBetween('log_date', [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()])->sum('hours'),
        ])->all();

        return view('supervisor.attendance.index', [
            'entries'    => $entries,
            'weekHours'  => $weekHours,
            'weekTarget' => 40,
            'internCount' => $interns->count(),
            'companyName' => $this->company()->name,
        ]);
    }

    /** Verify one or many logs */
    public function verify(Request $request)
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']]);

        $query   = AttendanceLog::whereIn('id', $data['ids'])->whereIn('student_id', $this->interns()->select('id'));
        $ids     = (clone $query)->pluck('student_id')->unique();
        $updated = $query->update(['verified_at' => now(), 'verified_by' => $request->user()->id, 'is_flagged' => false]);
        $this->recalculate($ids);

        return response()->json(['updated' => $updated]);
    }

    public function flag(Request $request, AttendanceLog $log)
    {
        abort_unless($this->interns()->whereKey($log->student_id)->exists(), 403);

        $log->update(['is_flagged' => true, 'verified_at' => null, 'verified_by' => null]);
        $this->recalculate(collect([$log->student_id]));

        return response()->json(['ok' => true]);
    }

    /** Put a verified or flagged log back in the pending list */
    public function reset(AttendanceLog $log)
    {
        abort_unless($this->interns()->whereKey($log->student_id)->exists(), 403);

        $log->update(['is_flagged' => false, 'verified_at' => null, 'verified_by' => null]);
        $this->recalculate(collect([$log->student_id]));

        return response()->json(['ok' => true]);
    }

    /** Verified hours changed: update those students' rendered hours, risk level and signals */
    private function recalculate($studentIds): void
    {
        $forecast = app(\App\Support\ProgressForecast::class);
        \App\Models\Student::whereIn('id', $studentIds)->get()->each(fn ($s) => $forecast->refresh($s));
    }
}

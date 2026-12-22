<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\RestDayRequest;
use App\Support\ProgressForecast;
use Illuminate\Http\Request;

/** Interns who are behind ask to work weekends or holidays; only the company supervisor can approve it */
class RestDayController extends Controller
{
    use ResolvesCompany;

    public function index()
    {
        $base = RestDayRequest::with('student')->whereIn('student_id', $this->interns()->select('id'));

        return view('supervisor.restdays.index', [
            'pending' => (clone $base)->where('status', 'pending')->orderBy('work_date')->get(),
            'history' => (clone $base)->where('status', '!=', 'pending')->latest('decided_at')->limit(15)->get(),
        ]);
    }

    public function decide(Request $request, RestDayRequest $restDay)
    {
        abort_unless($this->interns()->whereKey($restDay->student_id)->exists(), 403);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,declined'],
            'response' => ['nullable', 'string', 'max:300'],
        ]);

        if ($restDay->status !== 'pending') {
            return back()->with('error', 'That request was already answered.');
        }

        // A day that has already passed cannot be approved any more
        if ($data['decision'] === 'approved' && $restDay->work_date->lt(today())) {
            $data['decision'] = 'declined';
            $data['response'] = trim(($data['response'] ?? '') . ' (That day has already passed.)');
        }

        $restDay->update([
            'status' => $data['decision'], 'response' => $data['response'] ?? null,
            'decided_by' => $request->user()->id, 'decided_at' => now(),
        ]);

        if ($data['decision'] === 'approved') {
            app(ProgressForecast::class)->refresh($restDay->student);   // the extra day counts towards the forecast
        }

        return back()->with('status', $data['decision'] === 'approved'
            ? $restDay->student->full_name . ' may clock in on ' . $restDay->work_date->format('l, M j') . '.'
            : 'Request declined.');
    }
}

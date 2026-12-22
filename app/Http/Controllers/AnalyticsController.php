<?php

namespace App\Http\Controllers;

use App\Support\AnalyticsReport;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $report = $this->report($request);

        return view('analytics.index', [
            'data'      => $report->build(),
            'accuracy'  => \App\Support\PredictionAccuracy::build(),
            'programs'  => $report->programs(),
            'weeks'     => $report->weeks(),
            'programId' => $request->integer('program') ?: null,
            'periods'   => AnalyticsReport::PERIODS,
            'scope'     => $request->user()->role === \App\Enums\UserRole::FacultySupervisor ? 'your assigned students' : 'all interns you can see',
        ]);
    }

    /** One row per student, for spreadsheets */
    public function export(Request $request)
    {
        $report = $this->report($request);
        $rows   = $report->exportRows();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // so Excel reads names with accents correctly
            fputcsv($out, AnalyticsReport::exportHeader());

            foreach ($rows as $row) {
                // a cell that starts with = + - @ would be run as a formula by a spreadsheet
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $row));
            }

            fclose($out);
        }, 'ojt-analytics-' . today()->toDateString() . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function report(Request $request): AnalyticsReport
    {
        return new AnalyticsReport($request->user(), $request->integer('weeks', 8), $request->integer('program') ?: null);
    }
}

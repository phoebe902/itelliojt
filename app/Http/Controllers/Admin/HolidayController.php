<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Days with no regular duty. Attendance, the forecast and the DTR all read this list. */
class HolidayController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->query('year', now()->year);

        return view('admin.holidays.index', [
            'year'     => $year,
            'holidays' => Holiday::whereYear('date', $year)->orderBy('date')->get(),
            'types'    => Holiday::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date', Rule::unique('holidays', 'date')],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(array_keys(Holiday::TYPES))],
        ], ['date.unique' => 'That date is already on the list.']);

        Holiday::create($data);

        return redirect()->route('admin.holidays.index', ['year' => substr($data['date'], 0, 4)])->with('status', 'Holiday added.');
    }

    public function seed(Request $request)
    {
        $year = (int) $request->validate(['year' => ['required', 'integer', 'between:2020,2100']])['year'];
        $n    = Holiday::seedYear($year);

        return redirect()->route('admin.holidays.index', ['year' => $year])
            ->with('status', $n ? "Added {$n} standard holidays for {$year}." : "The standard holidays for {$year} are already there.");
    }

    public function destroy(Holiday $holiday)
    {
        $year = $holiday->date->year;
        $holiday->delete();

        return redirect()->route('admin.holidays.index', ['year' => $year])->with('status', 'Holiday removed.');
    }
}

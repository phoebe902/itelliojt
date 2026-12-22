<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\SimpleXlsx;
use App\Support\StudentImport;
use Illuminate\Http\Request;

/** The administrator's list of students who are eligible for OJT (and so may request an account) */
class StudentImportController extends Controller
{
    /** The upload now lives on the Students page; old links and bookmarks land there */
    public function index()
    {
        return redirect()->route('students.index');
    }

    public function store(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:2048']], [
            'file.required' => 'Choose an Excel or CSV file to import.',
            'file.mimes'    => 'The file must be an Excel (.xlsx) or .csv file.',
            'file.max'      => 'The file may not be larger than 2 MB.',
        ]);

        $result = StudentImport::run($request->file('file')->getRealPath());

        if ($result['fatal']) {
            return back()->withErrors(['file' => $result['fatal']]);
        }

        return back()->with('import', $result);
    }

    /** An Excel template with a few sample rows (a CSV one when the server cannot make Excel files) */
    public function template()
    {
        if (! SimpleXlsx::available()) {
            return response(StudentImport::TEMPLATE, 200, [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="eligible-students-template.csv"',
            ]);
        }

        return response(StudentImport::templateWorkbook(), 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="eligible-students-template.xlsx"',
        ]);
    }
}

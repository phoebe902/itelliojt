<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Backup;
use Illuminate\Http\Request;

class BackupController extends Controller
{
    public function index()
    {
        return view('admin.backups.index', ['backups' => Backup::list()]);
    }

    public function store()
    {
        $name = Backup::create('manual');

        return back()->with('status', "Backup created: {$name}");
    }

    public function download(string $file)
    {
        $path = Backup::path($file);
        abort_unless($path, 404);

        return response()->download($path);
    }

    public function restore(Request $request, string $file)
    {
        abort_unless(Backup::path($file), 404);
        $request->validate(['confirm' => ['required', 'in:RESTORE']], ['confirm.in' => 'Type RESTORE exactly to confirm.']);

        try {
            Backup::restore($file);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Data restored from ' . $file . '. A safety backup of the previous data was saved first.');
    }

    public function destroy(string $file)
    {
        $path = Backup::path($file);
        abort_unless($path, 404);
        unlink($path);

        return back()->with('status', 'Backup deleted.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\ProgressNote;
use App\Models\Student;
use Illuminate\Http\Request;

class ProgressNoteController extends Controller
{
    public function store(Request $request, Student $student)
    {
        $user = $request->user();

        // Supervisors can only write about their own students
        if ($user->role === UserRole::FacultySupervisor) {
            abort_unless($student->faculty_id === $user->id, 403);
        }

        $data = $request->validateWithBag('note', [
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $student->notes()->create([
            'author_id'  => $user->id,
            'body'       => $data['body'],
            'is_flagged' => $request->boolean('is_flagged'),
        ]);

        return back()->with('status', 'Note added.');
    }

    public function resolve(Request $request, ProgressNote $note)
    {
        abort_unless($this->isStaff($request), 403);

        $note->update(['resolved_at' => now()]);

        return back()->with('status', 'Flag resolved.');
    }

    public function destroy(Request $request, ProgressNote $note)
    {
        abort_unless($this->isStaff($request) || $note->author_id === $request->user()->id, 403);

        $note->delete();

        return back()->with('status', 'Note deleted.');
    }

    private function isStaff(Request $request): bool
    {
        return in_array($request->user()->role, [UserRole::Coordinator, UserRole::Administrator], true);
    }
}
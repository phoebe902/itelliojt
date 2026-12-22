<?php

namespace App\Http\Controllers\Coordinator;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Support\Files;
use Illuminate\Http\Request;

/**
 * Coordinator view of internship applications (FR-04). Companies still make the decision;
 * the coordinator reviews every application, its documents and the outcome.
 * Students are already limited to the coordinator's college by Student's global scope,
 * and faculty supervisors only see applications of their own students.
 */
class ApplicationController extends Controller
{
    private const STATUSES = ['pending' => 'Pending', 'approved' => 'Approved', 'declined' => 'Declined'];

    public function index(Request $request)
    {
        $user   = $request->user();
        $status = $request->query('status');
        $q      = trim((string) $request->query('q', ''));

        $base = Application::query()->whereHas('student', function ($s) use ($user) {
            if ($user->role === UserRole::FacultySupervisor) {
                $s->where('faculty_id', $user->id);
            }
        });

        $counts = (clone $base)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $apps = (clone $base)
            ->with(['student.program', 'company'])
            ->when(array_key_exists($status, self::STATUSES), fn ($query) => $query->where('status', $status))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
                $query->where(function ($w) use ($like) {
                    $w->whereHas('student', fn ($s) => $s->where('first_name', 'like', $like)
                            ->orWhere('last_name', 'like', $like)->orWhere('student_number', 'like', $like))
                      ->orWhereHas('company', fn ($c) => $c->where('name', 'like', $like));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $apps->getCollection()->transform(function (Application $a) {
            $a->setAttribute('files', collect([['Letter of intent', $a->intent_path, 'intent'], ['Application letter', $a->letter_path, 'letter']])
                ->filter(fn ($f) => $f[1])->map(fn ($f) => ['label' => $f[0], 'url' => Files::url($f[2], $a->id)])->all());

            return $a;
        });

        return view('coordinator.applications.index', [
            'apps'     => $apps,
            'statuses' => self::STATUSES,
            'counts'   => $counts,
            'status'   => array_key_exists($status, self::STATUSES) ? $status : '',
            'q'        => $q,
            'total'    => $counts->sum(),
        ]);
    }
}

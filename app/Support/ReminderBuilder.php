<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\Application;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceLog;
use App\Models\Evaluation;
use App\Models\Placement;
use App\Models\Program;
use App\Models\RequirementSubmission;
use App\Models\Requirement;
use App\Models\RestDayRequest;
use App\Models\Setting;
use App\Models\Student;
use App\Models\TaskRescheduleRequest;
use App\Models\User;
use App\Models\WeeklyTask;

/**
 * Works out what one person should be reminded about today.
 * Returns a list of ['text' => ..., 'url' => ...] lines; empty means "send nothing".
 */
class ReminderBuilder
{
    public static function leadDays(): int
    {
        return (int) Setting::get('reminder_days', 3);
    }

    /** @return array<int, array{text: string, url: string}> */
    public static function for(User $user): array
    {
        return match ($user->role) {
            UserRole::Student           => self::student($user),
            UserRole::CompanySupervisor => self::companySupervisor($user),
            UserRole::Coordinator       => self::coordinator($user),
            UserRole::FacultySupervisor => self::faculty($user),
            UserRole::Administrator     => self::administrator(),
            default                     => [],
        };
    }

    private static function student(User $user): array
    {
        $student = Student::withoutGlobalScopes()->where('student_number', $user->student_number)->first();
        if (! $student) {
            return [];
        }

        $lines   = [];
        $limit   = today()->addDays(self::leadDays());
        $subs    = RequirementSubmission::where('student_id', $student->id)->get()->groupBy('requirement_id');
        $started = Placement::active()->where('student_id', $student->id)->value('start_date');
        $started = $started ? \Illuminate\Support\Carbon::parse($started) : null;
        $reqUrl  = route('student.requirements.index');

        Requirement::forProgram($student->program_id)->where('is_required', true)->where('type', 'document')->with('programs')->get()->each(function (Requirement $r) use (&$lines, $subs, $limit, $started, $reqUrl, $student) {
            $mine = $subs->get($r->id, collect());

            if ($r->recurrence === 'none') {
                $due = $r->dueOnFor($student);
                $sent = $mine->whereIn('status', ['submitted', 'approved'])->isNotEmpty();

                if ($due && ! $sent && $due->lte($limit)) {
                    $rejected = $mine->where('status', 'rejected')->isNotEmpty() ? ' (sent back, please resubmit)' : '';
                    $lines[] = ['text' => $r->name . ($due->isPast() && ! $due->isToday() ? ' — overdue since ' : ' — due ') . $due->format('M j') . $rejected, 'url' => $reqUrl];
                }

                return;
            }

            foreach (RequirementSchedule::missing($r, $started, $mine->pluck('period')) as $period) {
                $lines[] = ['text' => $r->name . ' — ' . RequirementSchedule::label($r, $period) . ' is overdue', 'url' => $reqUrl];
            }
        });

        WeeklyTask::where('student_id', $student->id)->whereIn('status', ['in_progress', 'revision'])
            ->whereDate('due_on', '<=', $limit)->orderBy('due_on')->get()
            ->each(function (WeeklyTask $w) use (&$lines) {
                $when    = $w->due_on->isPast() && ! $w->due_on->isToday() ? 'overdue since ' : 'due ';
                $lines[] = ['text' => "Week {$w->week_no} task “{$w->title}” — {$when}" . $w->due_on->format('M j') . ($w->status === 'revision' ? ' (needs revision)' : ''), 'url' => route('student.tasks.index')];
            });

        return $lines;
    }

    private static function companySupervisor(User $user): array
    {
        if (! $user->company_id) {
            return [];
        }

        $ids   = Student::withoutGlobalScopes()->where('company_id', $user->company_id)->pluck('id');
        $lines = [];

        $add = function (int $n, string $singular, string $plural, string $route) use (&$lines) {
            if ($n > 0) {
                $lines[] = ['text' => $n . ' ' . ($n === 1 ? $singular : $plural), 'url' => route($route)];
            }
        };

        $add(AttendanceLog::whereIn('student_id', $ids)->whereNull('verified_at')->count(), 'attendance entry to verify', 'attendance entries to verify', 'supervisor.attendance.index');
        $add(AttendanceCorrection::whereIn('student_id', $ids)->where('status', 'pending')->count(), 'attendance correction to decide', 'attendance corrections to decide', 'supervisor.corrections.index');
        $add(RestDayRequest::whereIn('student_id', $ids)->where('status', 'pending')->count(), 'rest-day request to decide', 'rest-day requests to decide', 'supervisor.restdays.index');
        $add(TaskRescheduleRequest::whereIn('student_id', $ids)->where('status', 'pending')->count(), 'due-date request to decide', 'due-date requests to decide', 'supervisor.reschedules.index');
        $add(WeeklyTask::whereIn('student_id', $ids)->where('status', 'submitted')->count(), 'weekly task proof to review', 'weekly task proofs to review', 'supervisor.assigntasks.index');
        $add(Application::where('company_id', $user->company_id)->where('status', 'pending')->count(), 'internship application to answer', 'internship applications to answer', 'supervisor.applications.index');

        return $lines;
    }

    private static function faculty(User $user): array
    {
        $students = Student::where('faculty_id', $user->id)->get();
        $lines    = [];

        $high = $students->filter(fn ($s) => $s->risk_level?->value === 'high')->count();
        if ($high) {
            $lines[] = ['text' => $high . ' of your ' . ($high === 1 ? 'intern is' : 'interns are') . ' at high risk', 'url' => route('monitoring.index')];
        }

        // Placed interns with no monitoring report in the last 14 days
        $recent = \App\Models\MonitoringReport::where('author_id', $user->id)->where('visit_date', '>=', today()->subDays(14))->pluck('student_id');
        $due    = $students->whereNotNull('company_id')->reject(fn ($s) => $recent->contains($s->id))->count();
        if ($due) {
            $lines[] = ['text' => $due . ' ' . ($due === 1 ? 'intern has' : 'interns have') . ' had no monitoring report in 14 days', 'url' => route('monitoring-reports.index')];
        }

        $evals = Evaluation::awaitingReview()->whereIn('student_id', $students->pluck('id'))->count();
        if ($evals) {
            $lines[] = ['text' => $evals . ' ' . ($evals === 1 ? 'evaluation was' : 'evaluations were') . ' submitted by company supervisors', 'url' => route('evaluations.index')];
        }

        return $lines;
    }

    private static function administrator(): array
    {
        $lines = [];

        $pending = User::where('status', 'pending')->count();
        if ($pending) {
            $lines[] = ['text' => $pending . ' ' . ($pending === 1 ? 'account is' : 'accounts are') . ' waiting for approval', 'url' => route('admin.users.index')];
        }

        $unplaced = Student::withoutGlobalScopes()->whereNull('company_id')->count();
        if ($unplaced) {
            $lines[] = ['text' => $unplaced . ' ' . ($unplaced === 1 ? 'student has' : 'students have') . ' no host company yet', 'url' => route('placements.index')];
        }

        $evals = Evaluation::withoutGlobalScopes()->awaitingReview()->count();
        if ($evals) {
            $lines[] = ['text' => $evals . ' ' . ($evals === 1 ? 'evaluation' : 'evaluations') . ' awaiting review', 'url' => route('evaluations.index')];
        }

        return $lines;
    }

    private static function coordinator(User $user): array
    {
        $students = Student::withoutGlobalScopes()
            ->when($user->college_id, fn ($q) => $q->whereIn('program_id', Program::where('college_id', $user->college_id)->select('id')))
            ->pluck('id');

        $lines = [];

        $submitted = RequirementSubmission::whereIn('student_id', $students)->where('status', 'submitted')->count();
        if ($submitted) {
            $lines[] = ['text' => $submitted . ' requirement ' . ($submitted === 1 ? 'submission' : 'submissions') . ' waiting for your review', 'url' => route('requirements.index')];
        }

        $evals = Evaluation::whereIn('student_id', $students)->awaitingReview()->count();
        if ($evals) {
            $lines[] = ['text' => $evals . ' ' . ($evals === 1 ? 'evaluation' : 'evaluations') . ' awaiting review', 'url' => route('evaluations.index')];
        }

        if ($user->college_id && ($name = $user->college?->name)) {
            $faculty = User::where('role', UserRole::FacultySupervisor->value)->where('status', 'pending')->where('department', $name)->count();
            if ($faculty) {
                $lines[] = ['text' => $faculty . ' faculty supervisor ' . ($faculty === 1 ? 'sign-up' : 'sign-ups') . ' waiting for approval', 'url' => route('college.faculty.index')];
            }
        }

        return $lines;
    }
}

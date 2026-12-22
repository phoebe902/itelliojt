<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\Evaluation;
use App\Models\Placement;
use App\Models\Requirement;
use App\Models\RequirementSubmission;
use App\Models\ScheduleEvent;
use App\Models\Student;
use App\Models\User;
use App\Models\WeeklyTask;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Everything that has a due date, in the shape the <x-due-calendar> component draws:
 * [{date: 'Y-m-d', title, detail, tone, kind}]. Worked out from live records, never stored.
 * Tone: rose = overdue, amber = due within 3 days, blue = upcoming, violet = scheduled event.
 */
class DueCalendar
{
    /** Only look this far back and ahead, so the calendar stays light */
    private const BACK_DAYS  = 60;
    private const AHEAD_DAYS = 120;

    public static function tone(Carbon $date): string
    {
        return match (true) {
            $date->lt(today())               => 'rose',
            $date->lte(today()->addDays(3))  => 'amber',
            default                          => 'blue',
        };
    }

    private static function item(Carbon $date, string $kind, string $title, string $detail = '', ?string $tone = null): array
    {
        return [
            'date'   => $date->format('Y-m-d'),
            'title'  => $title,
            'detail' => $detail,
            'kind'   => $kind,
            'tone'   => $tone ?? self::tone($date),
        ];
    }

    /** An intern's own deadlines */
    public static function forStudent(Student $student): array
    {
        $from = today()->subDays(self::BACK_DAYS);
        $to   = today()->addDays(self::AHEAD_DAYS);
        $out  = collect();

        // Weekly tasks that are not finished
        WeeklyTask::where('student_id', $student->id)->whereNotIn('status', ['approved'])
            ->whereBetween('due_on', [$from, $to])->get()
            ->each(fn (WeeklyTask $w) => $out->push(self::item($w->due_on, 'task', "Week {$w->week_no}: {$w->title}",
                $w->status === 'submitted' ? 'Submitted, waiting for your supervisor.' : 'Weekly task due.')));

        // Requirements with no accepted submission yet
        $subs    = RequirementSubmission::where('student_id', $student->id)->where('status', '!=', 'rejected')->get()->groupBy('requirement_id');
        $started = Placement::active()->where('student_id', $student->id)->value('start_date');
        $started = $started ? Carbon::parse($started) : null;

        Requirement::forProgram($student->program_id)->where('is_required', true)->where('type', 'document')->where('phase', '!=', 'after')->with('programs')->get()
            ->each(function (Requirement $r) use ($out, $subs, $started, $from, $to, $student) {
                $done = $subs->get($r->id, collect())->pluck('period')->all();

                if ($r->recurrence === 'none') {
                    $due = $r->dueOnFor($student);
                    if ($due && ! $done && $due->betweenIncluded($from, $to)) {
                        $out->push(self::item($due, 'requirement', $r->name, 'Requirement due.'));
                    }

                    return;
                }

                foreach (RequirementSchedule::periods($r, $started, $to) as $period) {
                    $due = RequirementSchedule::dueDate($r, $period);
                    if (! in_array($period, $done, true) && $due->betweenIncluded($from, $to)) {
                        $out->push(self::item($due, 'requirement', $r->name, RequirementSchedule::label($r, $period)));
                    }
                }
            });

        // Visits, meetings and other scheduled events for this intern
        ScheduleEvent::where('student_id', $student->id)->whereBetween('starts_at', [$from, $to])->get()
            ->each(fn (ScheduleEvent $e) => $out->push(self::item($e->starts_at, 'event', $e->title,
                trim(($e->location ? $e->location . ' · ' : '') . $e->starts_at->format('g:i A')), 'violet')));

        return self::sorted($out);
    }

    /** Deadlines a staff member or company supervisor keeps an eye on */
    public static function forStaff(User $user): array
    {
        $from = today()->subDays(self::BACK_DAYS);
        $to   = today()->addDays(self::AHEAD_DAYS);
        $out  = collect();

        $students = Student::query()
            ->when($user->role === UserRole::FacultySupervisor, fn ($q) => $q->where('faculty_id', $user->id))
            ->when($user->role === UserRole::CompanySupervisor, fn ($q) => $q->where('company_id', $user->company_id))
            ->pluck('id');
        $scoped = in_array($user->role, [UserRole::FacultySupervisor, UserRole::CompanySupervisor], true);

        // Evaluations still waiting to be submitted
        Evaluation::pending()->with('student')->whereBetween('due_on', [$from, $to])
            ->when($scoped, fn ($q) => $q->whereIn('student_id', $students))->get()
            ->groupBy(fn (Evaluation $e) => $e->due_on->format('Y-m-d') . '|' . $e->term)
            ->each(function (Collection $group) use ($out) {
                $first = $group->first();
                $names = $group->map(fn ($e) => $e->student->full_name)->take(3)->implode(', ') . ($group->count() > 3 ? ' +' . ($group->count() - 3) . ' more' : '');
                $out->push(self::item($first->due_on, 'evaluation', ucfirst($first->term) . ' evaluation due (' . $group->count() . ')', $names));
            });

        // Weekly task proof the company supervisor still has to review
        if ($user->role === UserRole::CompanySupervisor) {
            WeeklyTask::whereIn('student_id', $students)->whereIn('status', ['in_progress', 'submitted', 'revision'])
                ->whereBetween('due_on', [$from, $to])->with('student')->get()
                ->each(fn (WeeklyTask $w) => $out->push(self::item($w->due_on, 'task', "Week {$w->week_no}: {$w->student->full_name}",
                    $w->status === 'submitted' ? 'Proof submitted: ready to review.' : $w->title)));
        }

        // One-time requirement deadlines (office staff)
        if (! $scoped) {
            Requirement::where('recurrence', 'none')->get()
                ->filter(fn (Requirement $r) => $r->effective_due_on?->betweenIncluded($from, $to))
                ->each(fn (Requirement $r) => $out->push(self::item($r->effective_due_on, 'requirement', $r->name . ' deadline', 'Requirement due date.')));
        }

        // Scheduled visits and meetings
        ScheduleEvent::with('student')->whereBetween('starts_at', [$from, $to])
            ->when($scoped, fn ($q) => $q->whereIn('student_id', $students))->get()
            ->each(fn (ScheduleEvent $e) => $out->push(self::item($e->starts_at, 'event', $e->title,
                trim(($e->student?->full_name ? $e->student->full_name . ' · ' : '') . $e->starts_at->format('g:i A')), 'violet')));

        return self::sorted($out);
    }

    private static function sorted(Collection $items): array
    {
        return $items->sortBy('date')->values()->all();
    }
}

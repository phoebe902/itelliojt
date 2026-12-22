<?php

namespace App\Http\Controllers;

use App\Enums\EventType;
use App\Enums\UserRole;
use App\Models\Evaluation;
use App\Models\ScheduleEvent;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    private const DEFAULT_START = 8;    // the calendar always shows at least 8 AM ...
    private const DEFAULT_END   = 18;   // ... to 6 PM, and grows when an event falls outside that
    private const HOUR_PX       = 60;   // must match the 60px-per-hour grid in the view
    private const MAX_REPEATS   = 12;

    private int $startHour = self::DEFAULT_START;
    private int $endHour   = self::DEFAULT_END;

    public function index(Request $request)
    {
        $user = $request->user();

        try {
            $anchor = $request->filled('week') ? Carbon::parse($request->query('week')) : today();
        } catch (\Throwable) {
            $anchor = today();
        }

        $monday = $anchor->copy()->startOfWeek(Carbon::MONDAY);
        $sunday = $monday->copy()->addDays(6);

        $events = $this->visibleEvents($user)->with(['student', 'creator', 'program'])
            ->whereBetween('starts_at', [$monday, $sunday->copy()->endOfDay()])
            ->orderBy('starts_at')
            ->get();

        // Saturday and Sunday only get a column when something is booked on them
        $showWeekend = $events->contains(fn ($e) => $e->starts_at->isWeekend());
        $dayCount    = $showWeekend ? 7 : 5;

        $this->fitHours($events);

        $days = collect(range(0, $dayCount - 1))->map(function ($i) use ($monday, $events, $user) {
            $date = $monday->copy()->addDays($i);

            return [
                'date'    => $date,
                'isToday' => $date->isToday(),
                'items'   => $this->layout($events->filter(fn ($e) => $e->starts_at->isSameDay($date)), $user),
            ];
        });

        $last  = $monday->copy()->addDays($dayCount - 1);
        $label = $monday->isSameMonth($last)
            ? $monday->format('F j') . '–' . $last->format('j, Y')
            : $monday->format('M j') . ' – ' . $last->format('M j, Y');

        // Current-time line (only drawn inside today's column)
        $nowMinutes = $this->minutesFromStart(now());
        $nowTop     = ($nowMinutes >= 0 && $nowMinutes <= $this->totalMinutes()) ? $nowMinutes : null;

        $present = fn (ScheduleEvent $e) => $this->present($e, $user);

        return view('schedule.index', [
            'label'       => $label,
            'weekStart'   => $monday->toDateString(),
            'prevWeek'    => $monday->copy()->subWeek()->toDateString(),
            'nextWeek'    => $monday->copy()->addWeek()->toDateString(),
            'days'        => $days,
            'dayCount'    => $dayCount,
            'hours'       => range($this->startHour, $this->endHour - 1),
            'gridHeight'  => $this->totalMinutes(),
            'nowTop'      => $nowTop,
            'todayEvents' => $this->visibleEvents($user)->with(['student', 'creator', 'program'])
                ->whereBetween('starts_at', [today(), today()->endOfDay()])
                ->orderBy('starts_at')->get()->map($present),
            'upcoming'    => $this->visibleEvents($user)->with(['student', 'creator', 'program'])
                ->whereBetween('starts_at', [today()->addDay(), today()->addDays(14)->endOfDay()])
                ->orderBy('starts_at')->limit(6)->get()->map($present),
            'deadline'    => $this->nextEvaluationDeadline(),
            'types'       => EventType::cases(),
            'students'    => $this->assignableStudents($user)->orderBy('last_name')->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'canRepeat'   => self::MAX_REPEATS,
            'canShare'    => $user->role === UserRole::Coordinator,
            'shareTo'     => $user->role === UserRole::Coordinator ? $this->shareAudience($user) : null,
        ]);
    }

    public function store(Request $request)
    {
        $data   = $request->validate($this->rules($request));
        $repeat = (int) ($data['repeat_weeks'] ?? 0);
        $starts = Carbon::parse("{$data['date']} {$data['start_time']}");
        $user   = $request->user();

        $firstStart = null;
        $warnings   = [];
        $share      = $this->shareFields($request, $data);

        // "Repeat weekly" creates one ordinary event per week, each one editable on its own
        for ($i = 0; $i <= $repeat; $i++) {
            $start = $starts->copy()->addWeeks($i);
            $end   = ! empty($data['end_time']) ? Carbon::parse($start->toDateString() . " {$data['end_time']}") : null;

            if ($clash = $this->clash($data['student_id'] ?? null, $start, $end, null)) {
                $warnings[] = $start->format('M j');
            }

            ScheduleEvent::create([
                'title'      => $data['title'],
                'type'       => $data['type'],
                'student_id' => $data['student_id'] ?? null,
                'created_by' => $user->id,
                'location'   => $data['location'] ?? null,
                ...$share,
                'starts_at'  => $start,
                'ends_at'    => $end,
            ]);

            $firstStart ??= $start;
        }

        $message = $repeat > 0 ? 'Added ' . ($repeat + 1) . ' weekly events to the schedule.' : 'Event added to the schedule.';
        if ($share['shared']) {
            $n = $this->facultyQuery($user, $share['program_id'])->count();
            $message .= " It now shows on the calendars of {$n} faculty " . str('supervisor')->plural($n) . '.';
        }

        return $this->back($firstStart, $message, $warnings);
    }

    public function update(Request $request, ScheduleEvent $event)
    {
        abort_unless($event->canBeChangedBy($request->user()), 403, 'You can only change events you added yourself.');

        $data   = $request->validate($this->rules($request, editing: true));
        $starts = Carbon::parse("{$data['date']} {$data['start_time']}");
        $ends   = ! empty($data['end_time']) ? Carbon::parse("{$data['date']} {$data['end_time']}") : null;

        $warnings = $this->clash($data['student_id'] ?? null, $starts, $ends, $event->id) ? [$starts->format('M j')] : [];

        $event->update([
            'title'      => $data['title'],
            'type'       => $data['type'],
            'student_id' => $data['student_id'] ?? null,
            'location'   => $data['location'] ?? null,
            'starts_at'  => $starts,
            'ends_at'    => $ends,
            ...$this->shareFields($request, $data),
        ]);

        return $this->back($starts, 'Event updated.', $warnings);
    }

    public function destroy(Request $request, ScheduleEvent $event)
    {
        abort_unless($event->canBeChangedBy($request->user()), 403, 'You can only delete events you added yourself.');

        $when = $event->starts_at->copy();
        $event->delete();

        return $this->back($when, 'Event deleted.');
    }

    // ---------------------------------------------------------------------------------------

    private function rules(Request $request, bool $editing = false): array
    {
        $user = $request->user();

        return [
            'title'        => ['required', 'string', 'max:120'],
            'type'         => ['required', Rule::enum(EventType::class)],
            'date'         => ['required', 'date'],
            'start_time'   => ['required', 'date_format:H:i'],
            'end_time'     => ['nullable', 'date_format:H:i', 'after:start_time'],
            'location'     => ['nullable', 'string', 'max:120'],
            'student_id'   => ['nullable', Rule::exists('students', 'id')->where(
                fn ($q) => $user->role === UserRole::FacultySupervisor ? $q->where('faculty_id', $user->id) : $q
            ), function ($attr, $value, $fail) use ($user) {
                // Coordinators: the student must also be in their own college
                if ($value && $user->role === UserRole::Coordinator && ! Student::whereKey($value)->exists()) {
                    $fail('That student is not in your college.');
                }
            }],
            'share'        => ['nullable', 'boolean'],
            'program_id'   => ['nullable', Rule::exists('programs', 'id')->where(
                fn ($q) => $user->college_id && $user->role === UserRole::Coordinator ? $q->where('college_id', $user->college_id) : $q
            )],
            'repeat_weeks' => $editing ? ['prohibited'] : ['nullable', 'integer', 'min:0', 'max:' . self::MAX_REPEATS],
        ];
    }

    /**
     * Events this person may see.
     * Coordinators: their college's. A shared event from another college stays out of sight.
     * Faculty: their own students' and their own, plus events a coordinator shared with them.
     */
    private function visibleEvents($user): Builder
    {
        return ScheduleEvent::visibleTo($user);
    }

    /** "Share with faculty" is a coordinator-only option: the event is flagged and limited to their college (and optionally one program) */
    private function shareFields(Request $request, array $data): array
    {
        $user = $request->user();

        // A coordinator's visitation schedule always reaches faculty: the tagged intern's own supervisor,
        // or (with no intern picked) the faculty of the college / chosen program.
        $isOpenVisit = $user->role === UserRole::Coordinator
            && ($data['type'] ?? null) === EventType::Visit->value
            && empty($data['student_id']);
        if ($isOpenVisit) {
            $data['share'] = true;
        }

        if ($user->role !== UserRole::Coordinator || empty($data['share'])) {
            return ['shared' => false, 'college_id' => $user->role === UserRole::Coordinator ? $user->college_id : null, 'program_id' => null];
        }

        return ['shared' => true, 'college_id' => $user->college_id, 'program_id' => $data['program_id'] ?? null];
    }

    /** Active faculty supervisors who would see an event shared by this coordinator (optionally one program only) */
    private function facultyQuery($user, ?int $programId = null)
    {
        return \App\Models\User::where('role', UserRole::FacultySupervisor->value)->where('status', 'active')
            ->whereHas('programs', fn ($q) => $q
                ->when($programId, fn ($w) => $w->where('programs.id', $programId))
                ->when(! $programId && $user->college_id, fn ($w) => $w->where('programs.college_id', $user->college_id)));
    }

    /** What the "share" box offers: the whole college, or one program, with how many faculty each reaches */
    private function shareAudience($user): array
    {
        $programs = \App\Models\Program::query()
            ->when($user->college_id, fn ($q) => $q->where('college_id', $user->college_id))
            ->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']);

        return [
            'all'      => $this->facultyQuery($user)->count(),
            'programs' => $programs->map(fn ($p) => ['id' => $p->id, 'label' => "{$p->code} — {$p->name}", 'faculty' => $this->facultyQuery($user, $p->id)->count()])->all(),
        ];
    }

    private function assignableStudents($user): Builder
    {
        return Student::query()->when($user->role === UserRole::FacultySupervisor, fn ($q) => $q->where('faculty_id', $user->id));
    }

    /** Is the intern already booked at that time? (a warning only; the event is still saved) */
    private function clash(?int $studentId, Carbon $start, ?Carbon $end, ?int $ignoreId): bool
    {
        if (! $studentId) {
            return false;
        }

        $end ??= $start->copy()->addHour();

        return ScheduleEvent::where('student_id', $studentId)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('starts_at', '<', $end)
            ->get()
            ->contains(fn (ScheduleEvent $e) => ($e->ends_at ?? $e->starts_at->copy()->addHour())->gt($start));
    }

    private function back(?Carbon $when, string $message, array $clashes = [])
    {
        $redirect = redirect()
            ->route('schedule.index', $when ? ['week' => $when->copy()->startOfWeek(Carbon::MONDAY)->toDateString()] : [])
            ->with('status', $message);

        if ($clashes) {
            $redirect->with('warning', 'Heads up: the student already has something booked at that time (' . implode(', ', array_unique($clashes)) . ').');
        }

        return $redirect;
    }

    /** What the page needs to draw an event and to open it in the edit dialog */
    private function present(ScheduleEvent $e, $user): array
    {
        $can = $e->canBeChangedBy($user);

        return [
            'model'  => $e,
            'edit'   => [
                'id'         => $e->id,
                'title'      => $e->title,
                'type'       => $e->type->value,
                'date'       => $e->starts_at->toDateString(),
                'start_time' => $e->starts_at->format('H:i'),
                'end_time'   => $e->ends_at?->format('H:i') ?? '',
                'location'   => $e->location ?? '',
                'student_id' => $e->student_id ? (string) $e->student_id : '',
                'student'    => $e->student?->full_name,
                'shared'     => (bool) $e->shared,
                'program_id' => $e->program_id ? (string) $e->program_id : '',
                'sharedBy'   => $e->shared && $e->created_by !== $user->id ? ($e->creator?->full_name ?? 'a coordinator') : '',
                'sharedTo'   => $e->shared ? ($e->program?->code ? $e->program->code . ' faculty supervisors' : 'faculty supervisors') : '',
                'can'        => $can,
                'updateUrl'  => $can ? route('schedule.update', $e) : null,
                'deleteUrl'  => $can ? route('schedule.destroy', $e) : null,
            ],
        ];
    }

    /** "Important deadline" card: next pending midterm evaluation due date */
    private function nextEvaluationDeadline(): ?array
    {
        $nextDue = Evaluation::term('midterm')->pending()->where('due_on', '>=', today())->min('due_on');

        if (! $nextDue) {
            return null;
        }

        $days = (int) today()->diffInDays(Carbon::parse($nextDue), false);

        return [
            'title'     => 'Midterm evaluations',
            'remaining' => Evaluation::term('midterm')->pending()->count(),
            'label'     => match (true) {
                $days <= 0  => 'Due today',
                $days === 1 => 'Due tomorrow',
                default     => "Due in {$days} days",
            },
        ];
    }

    /** Grow the visible hours so an early or late event is never hidden */
    private function fitHours(Collection $events): void
    {
        foreach ($events as $e) {
            $this->startHour = min($this->startHour, $e->starts_at->hour);
            $end             = $this->endOf($e);
            $endHour         = $end->isSameDay($e->starts_at) ? ($end->minute > 0 ? $end->hour + 1 : $end->hour) : 24;
            $this->endHour   = max($this->endHour, min(24, $endHour));
        }
    }

    /**
     * Turn a day's events into positioned blocks. Overlapping events
     * are split into side-by-side lanes.
     */
    private function layout(Collection $events, $user): array
    {
        $events = $events->sortBy('starts_at')->values();

        // 1. Group overlapping events into clusters
        $clusters   = [];
        $current    = [];
        $clusterEnd = null;

        foreach ($events as $event) {
            $end = $this->endOf($event);

            if ($clusterEnd !== null && $event->starts_at >= $clusterEnd) {
                $clusters[] = $current;
                $current    = [];
                $clusterEnd = null;
            }

            $current[]  = $event;
            $clusterEnd = ($clusterEnd === null || $end > $clusterEnd) ? $end : $clusterEnd;
        }

        if ($current) {
            $clusters[] = $current;
        }

        // 2. Give each event in a cluster its own lane, then position it
        $items = [];
        $total = $this->totalMinutes();

        foreach ($clusters as $cluster) {
            $laneEnds = [];
            $placed   = [];

            foreach ($cluster as $event) {
                $lane = null;

                foreach ($laneEnds as $i => $laneEnd) {
                    if ($event->starts_at >= $laneEnd) {
                        $lane = $i;
                        break;
                    }
                }

                $lane ??= count($laneEnds);
                $laneEnds[$lane] = $this->endOf($event);
                $placed[] = [$event, $lane];
            }

            $lanes = count($laneEnds);

            foreach ($placed as [$event, $lane]) {
                $start = max(0, $this->minutesFromStart($event->starts_at));
                $end   = min($total, $this->minutesFromStart($this->endOf($event)));

                if ($end <= $start) {
                    continue;   // outside the visible hours
                }

                $items[] = $this->present($event, $user) + [
                    'event'  => $event,
                    'top'    => $start * self::HOUR_PX / 60,
                    'height' => max(30, ($end - $start) * self::HOUR_PX / 60),
                    'left'   => $lane / $lanes * 100,
                    'width'  => 100 / $lanes,
                ];
            }
        }

        return $items;
    }

    private function endOf(ScheduleEvent $event): Carbon
    {
        return $event->ends_at ?? $event->starts_at->copy()->addHour();
    }

    private function minutesFromStart(Carbon $time): int
    {
        return ($time->hour - $this->startHour) * 60 + $time->minute;
    }

    private function totalMinutes(): int
    {
        return ($this->endHour - $this->startHour) * 60;
    }
}

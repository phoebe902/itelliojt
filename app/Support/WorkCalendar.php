<?php

namespace App\Support;

use App\Enums\RiskLevel;
use App\Models\Holiday;
use App\Models\RestDayRequest;
use App\Models\Student;
use Illuminate\Support\Carbon;

/**
 * Which days an intern may log duty.
 * Regular duty days are weekdays that are not holidays. A weekend or holiday opens up for one intern only when
 * the company supervisor approved a rest-day request, and an intern can only ask while the forecast says they are behind.
 */
class WorkCalendar
{
    public static function isWorkday(Carbon $date): bool
    {
        return $date->isWeekday() && Holiday::nameOn($date) === null;
    }

    /** "Saturday", "Rizal Day"... or null on a regular duty day */
    public static function restLabel(Carbon $date): ?string
    {
        if ($name = Holiday::nameOn($date)) {
            return $name;
        }

        return $date->isWeekend() ? $date->format('l') : null;
    }

    public static function hasApprovedRestDay(Student $student, Carbon $date): bool
    {
        return RestDayRequest::withoutGlobalScopes()->where('student_id', $student->id)->where('status', 'approved')
            ->whereDate('work_date', $date->toDateString())->exists();
    }

    public static function canWork(Student $student, Carbon $date): bool
    {
        return self::isWorkday($date) || self::hasApprovedRestDay($student, $date);
    }

    /** Duty days in a range (inclusive): regular workdays plus this intern's approved rest days */
    public static function countDays(Carbon $from, Carbon $to, ?Student $student = null): int
    {
        if ($from->gt($to)) {
            return 0;
        }

        $n = 0;
        for ($d = $from->copy()->startOfDay(); $d->lte($to); $d->addDay()) {
            if (self::isWorkday($d)) {
                $n++;
            }
        }

        if ($student) {
            $n += RestDayRequest::withoutGlobalScopes()->where('student_id', $student->id)->where('status', 'approved')
                ->whereBetween('work_date', [$from->toDateString(), $to->toDateString()])
                ->get()->filter(fn ($r) => ! self::isWorkday($r->work_date))->count();
        }

        return $n;
    }

    /**
     * Why this intern cannot ask to work on a rest day, or null when they can.
     * Only interns the predictive forecast marks as behind (medium or high risk) may ask.
     */
    public static function whyCannotRequest(Student $student): ?string
    {
        if (! $student->company_id) {
            return 'You need a placement before you can ask to work extra days.';
        }

        $level = app(ProgressForecast::class)->forStudent($student)['level'] ?? $student->risk_level?->value ?? 'on_track';

        return $level === RiskLevel::OnTrack->value || $level === null
            ? 'Rest-day work opens up when your progress forecast shows you are behind. You are on track right now.'
            : null;
    }

    /** The forecast level used for a new request */
    public static function level(Student $student): string
    {
        return app(ProgressForecast::class)->forStudent($student)['level'] ?? 'on_track';
    }
}

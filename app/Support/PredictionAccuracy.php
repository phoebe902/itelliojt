<?php

namespace App\Support;

use App\Models\ActionPlan;
use App\Models\CatchupPlan;
use App\Models\Placement;
use App\Models\RiskSnapshot;
use App\Models\Student;

/**
 * "How accurate were we?" Checks the prediction against what really happened, from records the system already keeps:
 *  1. Of the interns who have finished, how many did the system flag four weeks before their end date, and did they really finish late?
 *  2. Of the interns flagged two or more weeks ago, how many are on track now?
 *  3. Did the plans (action plans and catch-up plans) help?
 * Everything is counted only for the students the signed-in person can see (the college scope applies).
 */
class PredictionAccuracy
{
    /** Finished interns needed before the hit-rate means anything */
    public const MIN_FINISHED = 5;

    public static function build(): array
    {
        return [
            'lookahead' => self::lookahead(),
            'recovery'  => self::recovery(),
            'plans'     => self::plans(),
        ];
    }

    private static function lookahead(): array
    {
        $tp = $fp = $fn = $tn = 0;

        Student::whereNotNull('completed_at')->get()->each(function (Student $s) use (&$tp, &$fp, &$fn, &$tn) {
            $end = Placement::withoutGlobalScopes()->where('student_id', $s->id)->whereNotNull('end_date')->orderByDesc('id')->value('end_date');
            if (! $end) {
                return;
            }
            $end  = \Illuminate\Support\Carbon::parse($end)->startOfDay();
            $snap = RiskSnapshot::where('student_id', $s->id)->whereDate('snapshot_date', '<=', $end->copy()->subDays(28))->orderByDesc('snapshot_date')->first();
            if (! $snap) {
                return;   // no prediction was made that early
            }

            $flagged = $snap->level !== 'on_track';
            $late    = $s->completed_at->startOfDay()->gt($end);

            match (true) {
                $flagged && $late   => $tp++,
                $flagged && ! $late => $fp++,
                ! $flagged && $late => $fn++,
                default             => $tn++,
            };
        });

        $n = $tp + $fp + $fn + $tn;

        return [
            'n' => $n, 'enough' => $n >= self::MIN_FINISHED,
            'tp' => $tp, 'fp' => $fp, 'fn' => $fn, 'tn' => $tn,
            'caught'    => ($tp + $fn) > 0 ? (int) round($tp / ($tp + $fn) * 100) : null,   // of those who finished late, how many were flagged
            'correct'   => ($tp + $fp) > 0 ? (int) round($tp / ($tp + $fp) * 100) : null,   // of those flagged, how many really finished late
        ];
    }

    private static function recovery(): array
    {
        $cut     = today()->subDays(14);
        $flagged = RiskSnapshot::whereDate('snapshot_date', '<=', $cut)->whereIn('level', ['medium', 'high'])
            ->orderBy('snapshot_date')->get()->unique('student_id');

        $ids  = $flagged->pluck('student_id');
        $now  = Student::whereIn('id', $ids)->pluck('risk_level', 'id');
        $back = $now->filter(fn ($l) => ($l instanceof \BackedEnum ? $l->value : $l) === 'on_track')->count();

        return ['flagged' => $ids->count(), 'back' => $back, 'percent' => $ids->count() ? (int) round($back / $ids->count() * 100) : null];
    }

    private static function plans(): array
    {
        $closed = ActionPlan::whereIn('outcome', ['helped', 'not_helped'])->get();
        $catch  = CatchupPlan::whereIn('status', ['accepted', 'declined'])->get();

        $accepted = $catch->where('status', 'accepted');
        $better   = $accepted->filter(function (CatchupPlan $c) {
            $then = RiskSnapshot::where('student_id', $c->student_id)->whereDate('snapshot_date', '<=', $c->decided_at ?? $c->created_at)->orderByDesc('snapshot_date')->first();
            $now  = Student::whereKey($c->student_id)->value('risk_level');   // an enum, because Student casts risk_level
            $now  = $now instanceof \BackedEnum ? $now->value : $now;
            $rank = ['on_track' => 0, 'medium' => 1, 'high' => 2];

            return $then && ($rank[$now] ?? 0) < ($rank[$then->level] ?? 0);
        })->count();

        return [
            'action_total'   => $closed->count(),
            'action_helped'  => $closed->where('outcome', 'helped')->count(),
            'catchup_sent'   => $catch->count(),
            'catchup_agreed' => $accepted->count(),
            'catchup_better' => $better,
        ];
    }
}

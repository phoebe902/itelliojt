<?php

namespace App\Support;

use App\Models\Setting;

/**
 * The indicators behind the concern score, with the weight each one can add (FR-13: "configured indicators").
 * A coordinator can switch each one off or change its weight under Risk indicators in the coordinator menu.
 */
class RiskIndicators
{
    /** key => [label, default weight (the most it adds), what it looks at] */
    public const DEFS = [
        'pace'           => ['Behind the pace needed to finish', 50, 'Hours the intern is projected to miss by the end date'],
        'declining'      => ['Fewer hours than the week before', 5, 'A sharp drop in this week\'s hours'],
        'overdue'        => ['Overdue weekly tasks', 15, 'Weeks past the due date and not handed in'],
        'revision'       => ['Revisions waiting', 5, 'Weeks returned by the supervisor for changes'],
        'late'           => ['Frequent late arrivals', 5, 'Late arrivals in the last 30 days'],
        'late_streak'    => ['Late several days in a row', 5, 'The last three logged days were all late (an early sign)'],
        'silent'         => ['No recent attendance', 15, 'No log for several days'],
        'requirements'   => ['Missing requirements', 10, 'Pre-deployment requirements not yet approved'],
        'low_evaluation' => ['Low evaluation score', 10, 'The latest evaluation scored below 3.5 of 5'],
        'eval_drop'      => ['Evaluation score fell', 5, 'The latest evaluation is at least 0.5 below the one before'],
        'monitoring'     => ['Concern from a monitoring visit', 15, 'The faculty supervisor\'s latest visit report (last 30 days) says needs attention or critical'],
    ];

    public static function enabled(string $key): bool
    {
        return Setting::bool('risk_on_' . $key, true);
    }

    public static function maxWeight(string $key): int
    {
        return (int) Setting::get('risk_w_' . $key, self::DEFS[$key][1] ?? 0);
    }

    /** A weight worked out in code (built for the default maximum), scaled to what the administrator configured */
    public static function scale(string $key, int|float $weight): int
    {
        $default = self::DEFS[$key][1] ?? 0;

        return $default > 0 ? (int) round($weight * self::maxWeight($key) / $default) : (int) $weight;
    }
}

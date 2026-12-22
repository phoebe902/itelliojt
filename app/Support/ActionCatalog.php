<?php

namespace App\Support;

use App\Models\Student;
use Illuminate\Support\Carbon;

/**
 * The actions a student can choose from, each tied to the reasons it fixes.
 * Nothing here is stored: a plan copies the label, target and due date into its own rows.
 *
 * kind: at_least = reach the target, at_most = bring the number down to the target, manual = a person confirms it
 */
class ActionCatalog
{
    public const MAX_ITEMS = 3;

    public const ACTIONS = [
        'extra_hours' => [
            'label'       => 'Log more hours each week',
            'description' => 'Work a few more hours each week so the remaining hours still fit before the end date.',
            'addresses'   => ['pace', 'declining', 'silent'],
            'metric'      => 'weekly_hours',
            'kind'        => 'at_least',
            'weeks'       => 4,
            'approval'    => false,
        ],
        'daily_attendance' => [
            'label'       => 'Clock in every working day',
            'description' => 'Log attendance on each working day for the next two weeks so your supervisor can verify it.',
            'addresses'   => ['silent', 'declining', 'pace'],
            'metric'      => 'days_logged',
            'kind'        => 'at_least',
            'weeks'       => 2,
            'approval'    => false,
        ],
        'on_time' => [
            'label'       => 'Arrive on time',
            'description' => 'Clock in before 8:15 AM for the next two weeks.',
            'addresses'   => ['late'],
            'metric'      => 'late_count',
            'kind'        => 'at_most',
            'weeks'       => 2,
            'approval'    => false,
        ],
        'clear_overdue' => [
            'label'       => 'Hand in the overdue weekly tasks',
            'description' => 'Submit the weeks that are past their due date, oldest first.',
            'addresses'   => ['overdue'],
            'metric'      => 'overdue_tasks',
            'kind'        => 'at_most',
            'weeks'       => 2,
            'approval'    => false,
        ],
        'fix_revisions' => [
            'label'       => 'Resubmit the returned weeks',
            'description' => 'Make the changes your supervisor asked for and submit those weeks again.',
            'addresses'   => ['revision'],
            'metric'      => 'revisions_pending',
            'kind'        => 'at_most',
            'weeks'       => 1,
            'approval'    => false,
        ],
        'finish_requirements' => [
            'label'       => 'Complete the missing requirements',
            'description' => 'Upload the pre-deployment documents that are still missing or were sent back.',
            'addresses'   => ['requirements'],
            'metric'      => 'requirements_missing',
            'kind'        => 'at_most',
            'weeks'       => 2,
            'approval'    => false,
        ],
        'talk_supervisor' => [
            'label'       => 'Talk to your company supervisor',
            'description' => 'Ask what to improve and agree on one or two concrete changes.',
            'addresses'   => ['low_evaluation', 'overdue', 'revision'],
            'metric'      => 'self_report',
            'kind'        => 'manual',
            'weeks'       => 1,
            'approval'    => false,
        ],
        'request_extension' => [
            'label'       => 'Ask for a longer duty period',
            'description' => 'Ask your coordinator to extend your end date, or to allow weekend duty, so the hours can fit.',
            'addresses'   => ['pace'],
            'metric'      => 'self_report',
            'kind'        => 'manual',
            'weeks'       => 1,
            'approval'    => true,   // the coordinator must agree before the plan starts
        ],
    ];

    public static function has(string $key): bool
    {
        return isset(self::ACTIONS[$key]);
    }

    public static function kind(string $metric): string
    {
        return match ($metric) {
            'weekly_hours', 'days_logged' => 'at_least',
            'self_report'                 => 'manual',
            default                       => 'at_most',
        };
    }

    /** The catalog actions that answer the reasons a student has, best match first */
    public static function suggest(array $analysis, Student $student): array
    {
        $keys = array_column($analysis['reasons'] ?? [], 'key');
        $out  = [];

        foreach (self::ACTIONS as $key => $def) {
            $matched = array_values(array_intersect($def['addresses'], $keys));
            if (! $matched) {
                continue;
            }

            // an extension only makes sense when the pace gap is the problem
            if ($key === 'request_extension' && ! in_array('pace', $keys, true)) {
                continue;
            }

            $d = self::defaults($key, $student, $analysis);
            $out[] = [
                'key'         => $key,
                'label'       => $def['label'],
                'description' => $def['description'],
                'approval'    => $def['approval'],
                'matched'     => $matched,
                'summary'     => $d['summary'],
                'due_on'      => $d['due_on'],
                'score'       => count($matched),
            ];
        }

        // actions that answer more of the student's reasons first
        usort($out, fn ($a, $b) => $b['score'] <=> $a['score']);

        return $out;
    }

    /** Target, starting value, due date and a plain sentence for one action, worked out for this student */
    public static function defaults(string $key, Student $student, ?array $analysis = null): array
    {
        $def   = self::ACTIONS[$key];
        $due   = today()->addWeeks($def['weeks'])->startOfDay();
        $today = today();
        $start = $today->copy();

        switch ($def['metric']) {
            case 'weekly_hours':
                $needed   = (float) ($analysis['needed_per_week'] ?? 0);
                $target   = (float) min(50, max(40, (int) (ceil($needed / 2) * 2)));
                $baseline = ActionPlans::measure('weekly_hours', $student, $start);
                $summary  = 'Log about ' . self::n($target) . ' hours a week for ' . $def['weeks'] . ' weeks (you logged ' . self::n($baseline) . ' in the last 7 days).';
                break;

            case 'days_logged':
                $target   = (float) self::weekdaysBetween($today, $due);
                $baseline = 0.0;
                $summary  = 'Log attendance on all ' . self::n($target) . ' working days until ' . $due->format('M j') . '.';
                break;

            case 'late_count':
                $target   = 0.0;
                $baseline = ActionPlans::measure('late_count', $student, $today->copy()->subDays(30));
                $summary  = 'No late arrivals until ' . $due->format('M j') . ' (' . self::n($baseline) . ' in the last 30 days).';
                break;

            case 'overdue_tasks':
                $target   = 0.0;
                $baseline = ActionPlans::measure('overdue_tasks', $student, $start);
                $summary  = 'Hand in ' . self::n($baseline) . ' overdue ' . str('task')->plural((int) $baseline) . ' by ' . $due->format('M j') . '.';
                break;

            case 'revisions_pending':
                $target   = 0.0;
                $baseline = ActionPlans::measure('revisions_pending', $student, $start);
                $summary  = 'Resubmit ' . self::n($baseline) . ' returned ' . str('week')->plural((int) $baseline) . ' by ' . $due->format('M j') . '.';
                break;

            case 'requirements_missing':
                $target   = 0.0;
                $baseline = ActionPlans::measure('requirements_missing', $student, $start);
                $summary  = 'Get ' . self::n($baseline) . ' missing ' . str('requirement')->plural((int) $baseline) . ' approved by ' . $due->format('M j') . '.';
                break;

            default:   // self_report
                $target   = 1.0;
                $baseline = 0.0;
                $summary  = $key === 'request_extension'
                    ? 'Send your request to the coordinator by ' . $due->format('M j') . '.'
                    : 'Have the conversation by ' . $due->format('M j') . ' and tell us when it is done.';
        }

        return ['target' => $target, 'baseline' => $baseline, 'due_on' => $due, 'summary' => $summary];
    }

    private static function weekdaysBetween(Carbon $from, Carbon $to): int
    {
        $n = 0;
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $n += $d->isWeekday() ? 1 : 0;
        }

        return $n;
    }

    private static function n(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1), '0'), '.');
    }
}

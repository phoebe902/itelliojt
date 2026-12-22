<?php

namespace App\Support;

use App\Models\Evaluation;
use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * The company supervisor's evaluation form, laid out as the college's ITIP-3
 * "Internship Performance Evaluation Form": weighted sections, every row with a
 * period, a student outcome and a 1-5 rating, then a suitability and a hiring question.
 *
 * The sections and rows start as the ITIP-3 form below and the administrator can change them
 * (Administration > Evaluation form). A submitted evaluation keeps a copy of the form it was
 * filled in with (details.form), so later changes never rewrite old evaluations.
 */
class EvaluationCriteria
{
    public const MAX_SECTIONS = 6;
    public const MAX_ITEMS    = 15;

    public const DEFAULT_SECTIONS = [
        'tasks' => [
            'label' => 'Tasks', 'weight' => 40, 'column' => 'Department / Tasks',
            'items' => [
                'tasks_technology'    => 'Utilization of both hardware and software technologies',
                'tasks_maintenance'   => 'Maintenance tasks involving IT infrastructure',
                'tasks_user_needs'    => 'Addressing user needs related to management of computing technology within the HTE',
                'tasks_communication' => 'Communicating effectively through logical writing, presentations, and clear instructions',
                'tasks_teamwork'      => 'Working efficiently with a group and being a team player',
            ],
        ],
        'performance' => [
            'label' => 'Performance', 'weight' => 40, 'column' => 'Factors',
            'items' => [
                'perf_dependability' => 'Dependability',
                'perf_initiative'    => 'Initiative',
                'perf_follow_through' => 'Follow through on tasks',
                'perf_speed'         => 'Speed of tasks completion',
                'perf_time'          => 'Time management',
            ],
        ],
        'attitude' => [
            'label' => 'Attitude toward', 'weight' => 20, 'column' => 'Factors',
            'items' => [
                'att_hte'       => 'HTE / Organization / Company',
                'att_mentor'    => 'Mentor / Supervisor',
                'att_staff'     => 'Staff / Personnel',
                'att_customers' => 'Customers / Clients',
                'att_school'    => 'School',
            ],
        ],
    ];

    public const OUTCOMES = ['skilled' => 'Skilled', 'passed' => 'Passed', 'not_suited' => 'Not Suited', 'na' => 'N/A'];

    public const SUITABILITY = [
        'very_well'  => 'Very well suited',
        'quite_well' => 'Quite well suited',
        'moderately' => 'Moderately suited',
        'somewhat'   => 'Somewhat well suited',
        'not_well'   => 'Not well suited',
    ];

    /** Stored in evaluations.recommendation (older evaluations may hold "reservation") */
    public const HIRE = ['yes' => 'Yes', 'no' => 'No', 'not_sure' => 'Not sure'];

    public const HIRE_LABELS = ['yes' => 'Yes', 'no' => 'No', 'not_sure' => 'Not sure', 'reservation' => 'With reservations'];

    /** The ITIP-3 form as a list of sections: [{key, label, weight, column, items: [{key, label}]}] */
    public static function defaultForm(): array
    {
        return collect(self::DEFAULT_SECTIONS)->map(fn ($s, $k) => [
            'key' => $k, 'label' => $s['label'], 'weight' => $s['weight'], 'column' => $s['column'],
            'items' => collect($s['items'])->map(fn ($l, $ik) => ['key' => $ik, 'label' => $l])->values()->all(),
        ])->values()->all();
    }

    /** The form currently in use (the administrator's, or the ITIP-3 default) */
    public static function form(): array
    {
        $raw = Setting::get('evaluation_form');
        $raw = is_string($raw) ? json_decode($raw, true) : $raw;

        return (is_array($raw) ? self::normalize($raw) : null) ?? self::defaultForm();
    }

    public static function isCustomized(): bool
    {
        return self::form() !== self::defaultForm();
    }

    /** The form an evaluation was filled in with: its own copy when it has one, otherwise the current form */
    public static function formFor(?Evaluation $evaluation): array
    {
        $copy = $evaluation?->details['form'] ?? null;

        return (is_array($copy) ? self::normalize($copy) : null) ?? self::form();
    }

    /**
     * Clean up a form (from settings, a snapshot or the editor). Returns null when it is not usable.
     * Rows and sections without a valid key get a new one, so existing ratings stay attached to their rows.
     */
    public static function normalize(array $input): ?array
    {
        $usedSections = $usedItems = [];
        $out = [];

        foreach (array_values($input) as $sec) {
            if (! is_array($sec)) {
                continue;
            }

            $items = [];
            foreach (array_values((array) ($sec['items'] ?? [])) as $it) {
                $label = trim((string) (is_array($it) ? ($it['label'] ?? '') : $it));
                if ($label === '') {
                    continue;
                }
                $items[] = ['key' => self::uniqueKey(is_array($it) ? ($it['key'] ?? null) : null, 'r', $usedItems), 'label' => Str::limit($label, 200, '')];
            }

            $label = trim((string) ($sec['label'] ?? ''));
            if ($label === '' || ! $items) {
                continue;
            }

            $out[] = [
                'key'    => self::uniqueKey($sec['key'] ?? null, 's', $usedSections),
                'label'  => Str::limit($label, 60, ''),
                'weight' => max(1, min(100, (int) ($sec['weight'] ?? 0))),
                'column' => Str::limit(trim((string) ($sec['column'] ?? '')) ?: 'Factors', 40, ''),
                'items'  => array_slice($items, 0, self::MAX_ITEMS),
            ];
        }

        return $out ? array_slice($out, 0, self::MAX_SECTIONS) : null;
    }

    private static function uniqueKey(mixed $key, string $prefix, array &$used): string
    {
        $key = is_string($key) && preg_match('/^[a-z][a-z0-9_]{0,40}$/', $key) ? $key : null;

        while ($key === null || isset($used[$key])) {
            $key = $prefix . bin2hex(random_bytes(4));
        }

        return $used[$key] = $key;
    }

    /** @return array<int, array{key: string, label: string, hint: string, section: string}> every rated row */
    public static function all(?array $form = null): array
    {
        $out = [];
        foreach ($form ?? self::form() as $s) {
            foreach ($s['items'] as $item) {
                $out[] = ['key' => $item['key'], 'label' => $item['label'], 'hint' => $s['label'], 'section' => $s['key']];
            }
        }

        return $out;
    }

    /** @return string[] */
    public static function keys(?array $form = null): array
    {
        return array_column(self::all($form), 'key');
    }

    /** @return string[] */
    public static function sectionKeys(?array $form = null): array
    {
        return array_column($form ?? self::form(), 'key');
    }

    /** Section structure for the supervisor form */
    public static function sections(?array $form = null): array
    {
        return $form ?? self::form();
    }

    public static function sectionLabel(string $key, ?array $form = null): string
    {
        return collect($form ?? self::form())->firstWhere('key', $key)['label'] ?? Str::headline($key);
    }

    /** Average rating of one section (null when nothing in it is rated) */
    public static function sectionAverage(string $section, array $ratings, ?array $form = null): ?float
    {
        $sec  = collect($form ?? self::form())->firstWhere('key', $section);
        $vals = collect($sec['items'] ?? [])->pluck('key')
            ->map(fn ($k) => $ratings[$k] ?? null)->filter(fn ($v) => is_numeric($v));

        return $vals->isEmpty() ? null : round((float) $vals->avg(), 2);
    }

    /** Weighted overall rating out of 5, using each section's weight */
    public static function score(array $ratings, ?array $form = null): ?float
    {
        $form = $form ?? self::form();
        $sum  = $weights = 0;

        foreach ($form as $s) {
            $avg = self::sectionAverage($s['key'], $ratings, $form);
            if ($avg !== null) {
                $sum += $avg * $s['weight'];
                $weights += $s['weight'];
            }
        }

        return $weights ? round($sum / $weights, 1) : null;
    }
}

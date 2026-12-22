<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\CompanyRating;
use Illuminate\Database\Seeder;

/**
 * DEMO / TEST DATA: ratings and comments from the previous two batches of interns, so students of this semester can see
 * how earlier interns found each company. They belong to no student account (student_id is empty) and carry their
 * batch label instead. The scores differ per company but are the same every run. Safe to run again: it replaces
 * the earlier historical ratings and leaves ratings given by current students alone.
 */
class HistoricalRatingSeeder extends Seeder
{
    private const COMMENTS = [
        5 => [
            'Supportive supervisor and I learned a lot of hands-on skills.',
            'Great team, clear tasks and real responsibility from the first weeks.',
            'Welcoming workplace. I was trusted with real projects and given feedback often.',
            'Best decision I made for my OJT: the mentoring was patient and practical.',
        ],
        4 => [
            'Good learning experience overall, the tasks matched my course.',
            'Friendly staff and a manageable workload.',
            'Helpful mentors, though the schedule changed from time to time.',
            'Solid exposure to how the industry works. Could use a clearer orientation on day one.',
        ],
        3 => [
            'Decent experience, but I wished for more guidance at the start.',
            'Some tasks were not related to my program, others were very good.',
            'Fine overall. It depends a lot on which team you are assigned to.',
        ],
        2 => [
            'Workload was heavy and supervision was limited.',
            'Tasks were mostly clerical and I learned less than I hoped.',
        ],
    ];

    /** The two school years before the current one, e.g. in Dec 2026: "AY 2025-2026", "AY 2024-2025" */
    public static function batches(): array
    {
        $start = now()->month >= 6 ? now()->year : now()->year - 1;   // a school year starts in June

        return ["AY " . ($start - 1) . '-' . $start, "AY " . ($start - 2) . '-' . ($start - 1)];
    }

    public function run(): void
    {
        $batches = self::batches();

        // Query delete: no model events, so the averages are rebuilt once per company below
        CompanyRating::whereNull('student_id')->delete();

        Company::orderBy('id')->get()->each(function (Company $company) use ($batches) {
            $seed  = crc32($company->name);
            $base  = 3.6 + ($seed % 11) / 10;            // 3.6 to 4.6: some companies are better liked than others
            $count = 4 + ($seed >> 4) % 5;               // 4 to 8 earlier ratings

            for ($k = 0; $k < $count; $k++) {
                $wobble  = ((($seed >> ($k * 3)) & 7) - 3.5) * 0.5;
                $score   = (int) max(2, min(5, round($base + $wobble)));
                $options = self::COMMENTS[$score];

                CompanyRating::withoutEvents(fn () => CompanyRating::create([
                    'company_id' => $company->id,
                    'student_id' => null,
                    'score'      => $score,
                    'comment'    => ($seed + $k) % 4 === 0 ? null : $options[($seed + $k) % count($options)],
                    'batch'      => $batches[$k % 2],
                ]));
            }

            $company->refreshRating();
        });
    }
}

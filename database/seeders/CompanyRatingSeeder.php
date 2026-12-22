<?php

namespace Database\Seeders;

use App\Models\CompanyRating;
use App\Models\Student;
use Illuminate\Database\Seeder;

/**
 * DEMO ONLY: most placed interns have rated their host company, so the rating pages and averages have something to show.
 * Safe to run again (php artisan db:seed --class=CompanyRatingSeeder): it updates the same ratings instead of adding more.
 */
class CompanyRatingSeeder extends Seeder
{
    private const SCORES = [5, 4, 4, 5, 3, 4, 5, 4, 2, 4];

    private const COMMENTS = [
        5 => ['Supportive supervisor and I learned a lot of hands-on skills.', 'Great team, clear tasks and real responsibility.', 'Welcoming workplace. I was trusted with real projects.'],
        4 => ['Good learning experience overall, tasks were relevant to my course.', 'Friendly staff and a manageable workload.', 'Helpful mentors, though the schedule changed often.'],
        3 => ['Decent experience, but I wished for more guidance at the start.', 'Some tasks were not related to my program.'],
        2 => ['Workload was heavy and supervision was limited.'],
    ];

    public function run(): void
    {
        Student::withoutGlobalScopes()->whereNotNull('company_id')->orderBy('id')->get()->each(function (Student $s, int $i) {
            if ($i % 4 === 3) {
                return;   // about one intern in four has not rated yet
            }

            $score    = self::SCORES[($i + $s->company_id) % count(self::SCORES)];
            $comments = self::COMMENTS[$score];

            CompanyRating::updateOrCreate(
                ['company_id' => $s->company_id, 'student_id' => $s->id],
                ['score' => $score, 'comment' => $i % 3 === 0 ? null : $comments[$i % count($comments)]],
            );
        });
    }
}

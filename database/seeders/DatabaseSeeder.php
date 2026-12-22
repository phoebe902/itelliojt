<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ProgramSeeder::class,
            CompanySeeder::class,
            StudentSeeder::class,
            UserSeeder::class,          // administrator account
            AnalyticsSeeder::class,
            EvaluationSeeder::class,
            ScheduleSeeder::class,
            MetricSnapshotSeeder::class,
            CoordinatorSeeder::class,   // requirements, placements, coordinator account
            FacultySeeder::class,       // faculty supervisors + progress notes
            AttendanceLogSeeder::class,
            ModuleDemoSeeder::class,    // company supervisors, intern accounts, weekly tasks, applications
            CompanyRatingSeeder::class, // demo ratings of host companies by their interns
            HistoricalRatingSeeder::class, // ratings from the previous batches
        ]);

        // Demo scoping: the coordinator belongs to CICT and so do the demo students (FacultySeeder already tied
        // every faculty supervisor to their own college and programs)
        $cict = \App\Models\College::where('code', 'CICT')->first();
        if ($cict) {
            \App\Models\User::where('role', 'coordinator')->update(['college_id' => $cict->id]);
            \App\Models\Student::whereNull('program_id')->update(['program_id' => \App\Models\Program::where('code', 'BSIT')->value('id')]);
        }

        // The demo students' starting hours become carried-over hours; logged days add on top of them
        \App\Models\Student::all()->each(function ($s) {
            $verified = (float) \App\Models\AttendanceLog::where('student_id', $s->id)->whereNotNull('verified_at')->where('is_flagged', false)->sum('hours');
            $s->forceFill(['carried_hours' => max(0, (int) round($s->rendered_hours - $verified))])->save();
        });

        // A few faculty monitoring reports for the demo
        \App\Models\Student::whereNotNull('faculty_id')->whereNotNull('company_id')->limit(6)->get()->each(function ($s, $i) {
            \App\Models\MonitoringReport::create([
                'student_id' => $s->id, 'author_id' => $s->faculty_id, 'visit_date' => today()->subDays(3 + $i * 4),
                'mode' => ['onsite', 'online', 'phone'][$i % 3],
                'standing' => ['on_track', 'on_track', 'needs_attention'][$i % 3],
                'findings' => 'Met the student at the host company. Tasks are progressing and the supervisor reports regular attendance.',
                'recommendations' => $i % 3 === 2 ? 'Submit the pending weekly report and follow up on late arrivals.' : null,
            ]);
        });

        // Compute risk levels, risk signals and the cohort forecast from the demo data
        \Illuminate\Support\Facades\Artisan::call('ojt:forecast');

        $this->seedPredictionDemo();
    }

    /**
     * Demo data for the early-warning pages. DEMO ONLY: it invents last week's snapshot (so the
     * "better / worse than last week" badge has something to compare with) and starts one action plan.
     * In real use the nightly `ojt:forecast` builds this history by itself.
     */
    private function seedPredictionDemo(): void
    {
        \App\Models\RiskSnapshot::whereDate('snapshot_date', today())->get()->each(function ($now, $i) {
            \App\Models\RiskSnapshot::create([
                'student_id'    => $now->student_id,
                'snapshot_date' => today()->subDays(7)->toDateString(),
                'level'         => $now->level,
                'score'         => $i % 2 === 0 ? min(100, $now->score + 15) : max(0, $now->score - 15),   // some improving, some slipping
                'coverage'      => $now->coverage,
                'hours_short'   => $now->hours_short,
                'reasons'       => $now->reasons,
            ]);
        });

        // One student who is behind has already chosen a plan
        $student = \App\Models\Student::whereNotNull('company_id')->whereIn('risk_level', ['medium', 'high'])->orderBy('id')->first();
        if ($student && ! $student->actionPlans()->exists()) {
            app(\App\Support\ActionPlans::class)->create($student, ['daily_attendance', 'extra_hours']);
        }
    }
}

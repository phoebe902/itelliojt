<?php

namespace Database\Seeders;

use App\Models\Placement;
use App\Models\Requirement;
use App\Models\RequirementSubmission;
use App\Models\Student;
use App\Support\RequirementSchedule;
use Illuminate\Database\Seeder;

class CoordinatorSeeder extends Seeder
{
    public function run(): void
    {
        RequirementSubmission::query()->delete();
        Requirement::query()->delete();
        Placement::query()->delete();

        $now      = now();
        $students = Student::all();

        // ---- One active placement per student that already has a company ----
        $placements = $students->whereNotNull('company_id')->map(fn ($s) => [
            'student_id' => $s->id,
            'company_id' => $s->company_id,
            'start_date' => today()->subDays(random_int(20, 70))->toDateString(),
            'status'     => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ])->values()->all();

        foreach (array_chunk($placements, 500) as $chunk) {
            Placement::insert($chunk);
        }

        // ---- The coordinator's requirement list ----
        $definitions = RequirementSeeder::DEFINITIONS;

        $requirements = collect($definitions)->map(fn ($d, $i) => Requirement::create([
            'phase'       => $d[0],
            'type'        => $d[1],
            'recurrence'  => $d[2],
            'name'        => $d[3],
            'description' => $d[4],
            'is_required' => true,
            'sort_order'  => $i,
        ]));

        // ---- Submissions (students are still on duty, so nothing for "after OJT") ----
        $starts = Placement::pluck('start_date', 'student_id');
        $rows   = [];

        foreach ($students as $student) {
            $started = $starts[$student->id] ?? null;

            foreach ($requirements as $requirement) {
                if ($requirement->phase === 'after') {
                    continue;
                }

                $periods = $requirement->recurrence === 'none'
                    ? ['']
                    : RequirementSchedule::periods($requirement, $started);

                foreach ($periods as $period) {
                    $roll = random_int(1, 100);

                    if ($roll > 88) {
                        continue;   // not submitted
                    }

                    $status    = $roll <= 70 ? 'approved' : ($roll <= 80 ? 'submitted' : 'rejected');
                    $submitted = $now->copy()->subDays(random_int(1, 40));

                    $rows[] = [
                        'requirement_id' => $requirement->id,
                        'student_id'     => $student->id,
                        'period'         => $period,
                        'status'         => $status,
                        'submitted_at'   => $submitted,
                        'reviewed_at'    => $status === 'submitted' ? null : $submitted->copy()->addDay(),
                        'remarks'        => $status === 'rejected' ? 'Please upload a clearer copy.' : null,
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ];
                }
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            RequirementSubmission::insert($chunk);
        }
    }
}
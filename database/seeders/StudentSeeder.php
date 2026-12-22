<?php

namespace Database\Seeders;

use App\Models\College;
use App\Models\Company;
use App\Models\Student;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    /**
     * The demo students are all CICT students, so they are placed only at CICT's partner companies
     * (a coordinator can place interns nowhere else), and no company gets more interns than it has slots.
     */
    public function run(): void
    {
        $cict = College::where('code', 'CICT')->first();
        $pool = $cict ? $cict->companies()->orderBy('companies.id')->get() : collect();

        // Without colleges (an old database) fall back to every company
        if ($pool->isEmpty()) {
            $pool = Company::orderBy('id')->get();
        }

        // The three rows from the design
        $named = collect([
            Student::create(['student_number' => 'BSIT-2025-0142', 'first_name' => 'Joshua',  'last_name' => 'Mendoza',
                'company_id' => $pool[0]->id, 'rendered_hours' => 312, 'risk_level' => 'high']),
            Student::create(['student_number' => 'BSCS-2025-0089', 'first_name' => 'Angela',  'last_name' => 'Lim',
                'company_id' => $pool[1]->id, 'rendered_hours' => 379, 'risk_level' => 'medium']),
            Student::create(['student_number' => 'BSIT-2025-0118', 'first_name' => 'Mikaela', 'last_name' => 'Santos',
                'company_id' => $pool[2]->id, 'rendered_hours' => 418, 'risk_level' => 'on_track']),
        ]);

        // One entry per free slot, shuffled, so busier companies take more interns
        $slots = $pool->flatMap(fn (Company $c) => array_fill(0, max(0, $c->capacity - $named->where('company_id', $c->id)->count()), $c->id))
            ->shuffle()->values();

        Student::factory(120)->state(['company_id' => null])->create()
            ->each(fn (Student $s, int $i) => $s->update(['company_id' => $slots->get($i)]));   // null when the slots run out
    }
}

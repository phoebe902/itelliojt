<?php

namespace Database\Seeders;

use App\Models\AttendanceLog;
use App\Models\Student;
use Illuminate\Database\Seeder;

class AttendanceLogSeeder extends Seeder
{
    public function run(): void
    {
        AttendanceLog::query()->delete();

        $now  = now();
        $rows = [];

        foreach (Student::whereNotNull('company_id')->pluck('id') as $studentId) {
            for ($i = 0; $i < 30; $i++) {
                $day = today()->subDays($i);

                if ($day->isWeekend() || random_int(1, 100) > 85) {
                    continue;   // weekend, or absent
                }

                $rows[] = [
                    'student_id'  => $studentId,
                    'log_date'    => $day->toDateString(),
                    'hours'       => 8,
                    'verified_at' => $i >= 3 && random_int(1, 100) <= 80 ? $day->copy()->setTime(18, 0) : null,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            AttendanceLog::insert($chunk);
        }
    }
}
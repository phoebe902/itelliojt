<?php

namespace Database\Seeders;

use App\Models\College;
use App\Models\Program;
use App\Models\Student;
use Illuminate\Database\Seeder;

class ProgramSeeder extends Seeder
{
    public function run(): void
    {
        // Hours are placeholders: set each college's real OJT hours under Administration > Colleges
        $colleges = [
            'College of Teacher Education' => ['COE', 540],
            'College of Information and Communication Technology' => ['CICT', 486],
            'College of Agriculture and Environmental Science' => ['CAES', 486],
            'College of Engineering and Technology' => ['CET', 500],
            'College of Business Administration and Management' => ['CBM', 600],
            'College of Mathematics and Natural Sciences' => ['CMNS', 300],
            'College of Arts, Humanities and Social Sciences' => ['CAHSS', 300],
        ];

        // This college used to be seeded as CAMNS ("Arts, Mathematics and Natural Sciences"); rename it in place
        if (! College::where('code', 'CMNS')->exists()) {
            College::where('code', 'CAMNS')->update(['code' => 'CMNS']);
        }

        $ids = [];
        foreach ($colleges as $name => [$code, $hours]) {
            $ids[$name] = College::updateOrCreate(['code' => $code], ['name' => $name, 'required_hours' => $hours, 'is_active' => true])->id;
        }

        $programs = [
            ['BEEd', 'Bachelor of Elementary Education', 'College of Teacher Education'],
            ['BSEd-MATH', 'Bachelor of Secondary Education major in Mathematics', 'College of Teacher Education'],
            ['BSEd-SCI', 'Bachelor of Secondary Education major in Science', 'College of Teacher Education'],
            ['BSIT', 'Bachelor of Science in Information Technology', 'College of Information and Communication Technology'],
            ['BSIS', 'Bachelor of Science in Information System', 'College of Information and Communication Technology'],
            ['BSCT', 'Bachelor of Science in Communication Technology', 'College of Information and Communication Technology'],
            ['BSAM', 'Bachelor of Science in Animation and Multimedia Arts', 'College of Information and Communication Technology'],
            ['BSCS', 'BS Computer Science (demo data)', 'College of Information and Communication Technology'],
            ['BSA-CROP', 'Bachelor of Science in Agriculture major in Crop Science', 'College of Agriculture and Environmental Science'],
            ['BSA-ANIM', 'Bachelor of Science in Agriculture major in Animal Science', 'College of Agriculture and Environmental Science'],
            ['BSES', 'Bachelor of Science in Environmental Science', 'College of Agriculture and Environmental Science'],
            ['BSIndTech-AUTO', 'Bachelor of Science in Industrial Technology major in Automotive Technology', 'College of Engineering and Technology'],
            ['BSIndTech-CIVIL', 'Bachelor of Science in Industrial Technology major in Civil Technology', 'College of Engineering and Technology'],
            ['BSIndTech-FOOD', 'Bachelor of Science in Industrial Technology major in Food Technology', 'College of Engineering and Technology'],
            ['BSIndTech-ELEX', 'Bachelor of Science in Industrial Technology major in Electronics Technology', 'College of Engineering and Technology'],
            ['BSIndTech-ELEC', 'Bachelor of Science in Industrial Technology major in Electrical Technology', 'College of Engineering and Technology'],
            ['BEngTech-EE', 'Bachelor of Engineering Technology major in Electrical Engineering Technology', 'College of Engineering and Technology'],
            ['BEngTech-ECE', 'Bachelor of Engineering Technology major in Electronics Engineering Technology', 'College of Engineering and Technology'],
            ['BEngTech-ME', 'Bachelor of Engineering Technology major in Mechanical Engineering Technology', 'College of Engineering and Technology'],
            ['BEngTech-CE', 'Bachelor of Engineering Technology major in Construction Engineering Technology', 'College of Engineering and Technology'],
            ['BSHM', 'Bachelor of Science in Hospitality Management', 'College of Business Administration and Management'],
            ['BSTM', 'Bachelor of Science in Tourism Management', 'College of Business Administration and Management'],
            ['BS-MATH', 'Bachelor of Science in Mathematics', 'College of Mathematics and Natural Sciences'],
            ['BS-BIO', 'Bachelor of Science in Biology', 'College of Mathematics and Natural Sciences'],
            ['BAELS', 'Bachelor of Arts in English Language Studies', 'College of Arts, Humanities and Social Sciences'],
            ['BA-LIT', 'Bachelor of Arts in Literature', 'College of Arts, Humanities and Social Sciences'],
            ['BA-POLSCI', 'Bachelor of Arts in Political Science', 'College of Arts, Humanities and Social Sciences'],
        ];

        foreach ($programs as [$code, $name, $department]) {
            $program = Program::updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'college_id' => $ids[$department], 'required_hours' => null, 'is_active' => true],
            );

            // Link existing students whose student number starts with the program code
            Student::where('student_number', 'like', $code . '-%')->update(['program_id' => $program->id]);
        }
    }
}
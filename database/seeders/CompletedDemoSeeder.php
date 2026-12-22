<?php

namespace Database\Seeders;

use App\Enums\EvaluationStatus;
use App\Enums\UserRole;
use App\Models\AttendanceLog;
use App\Models\Company;
use App\Models\CompanyRating;
use App\Models\Evaluation;
use App\Models\Placement;
use App\Models\Program;
use App\Models\Requirement;
use App\Models\RequirementSubmission;
use App\Models\Student;
use App\Models\User;
use App\Models\WeeklyTask;
use App\Support\RequirementSchedule;
use App\Support\ProgressForecast;
use App\Support\WorkCalendar;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * DEMO / TEST ONLY: one intern whose OJT is already COMPLETED, so the completion, clearance, evaluation and
 * history pages have a finished record to show.
 *
 *     php artisan db:seed --class=CompletedDemoSeeder          (safe to run again; it rebuilds this intern)
 *
 * Login (password "password"):  completed@student.test   Carlo Completed
 *
 * Every required hour is verified, every weekly task is approved, every requirement (before, during and after OJT)
 * is approved, the company supervisor's evaluation is in, and the coordinator has recorded the OJT as completed.
 * Run RiskDemoSeeder first (or use FreshStartSeeder, which does): it creates the company supervisor and faculty supervisor used here.
 */
class CompletedDemoSeeder extends Seeder
{
    private const TITLES = [
        'Orientation and environment setup', 'Requirements gathering', 'System analysis and design', 'Database design',
        'Core module development', 'Interface development', 'Integration and API work', 'Testing and debugging',
        'Documentation', 'User acceptance testing', 'Deployment and handover', 'Performance review and fixes', 'Final report and presentation',
    ];

    public function run(): void
    {
        $program = Program::where('code', 'BSIT')->first() ?? Program::first();
        $company = Company::whereHas('colleges', fn ($q) => $q->whereKey($program?->college_id))->orderBy('id')->skip(1)->first()
            ?? Company::whereHas('colleges', fn ($q) => $q->whereKey($program?->college_id))->orderBy('id')->first()
            ?? Company::orderBy('id')->first();

        if (! $program || ! $company) {
            $this->command?->error('Run the program and company seeders first.');

            return;
        }

        $supervisor = User::where('role', UserRole::CompanySupervisor->value)->where('company_id', $company->id)->first()
            ?? User::updateOrCreate(['email' => 'completed.supervisor@company.test'], [
                'username' => 'completed.supervisor', 'first_name' => 'Carmen', 'last_name' => 'Supervisor',
                'password' => Hash::make('password'), 'role' => UserRole::CompanySupervisor, 'status' => 'active', 'company_id' => $company->id,
            ]);
        $company->update(['supervisor_name' => $company->supervisor_name ?: $supervisor->first_name . ' ' . $supervisor->last_name]);
        $faculty = User::where('email', 'riskdemo.faculty@example.test')->first();

        $required = (int) $program->hours;
        $carried  = 40;
        $weeks    = (int) ceil($required / 40);
        $start    = now()->startOfWeek()->subWeeks($weeks + 2)->startOfDay();
        $end      = $start->copy()->addWeeks($weeks)->subDays(3);
        $finished = today()->subDays(5);

        $student = Student::withoutGlobalScopes()->updateOrCreate(['student_number' => 'BSIT-DEMO-0004'], [
            'first_name' => 'Carlo', 'last_name' => 'Completed', 'company_id' => $company->id, 'program_id' => $program->id,
            'faculty_id' => $faculty?->id, 'required_hours' => $required, 'carried_hours' => $carried, 'rendered_hours' => 0, 'risk_level' => 'on_track',
        ]);

        User::updateOrCreate(['email' => 'completed@student.test'], [
            'username' => 'completed', 'first_name' => 'Carlo', 'last_name' => 'Completed',
            'password' => Hash::make('password'), 'role' => UserRole::Student, 'status' => 'active', 'student_number' => 'BSIT-DEMO-0004',
        ]);

        // Rebuild from scratch so running it again gives the same picture
        $student->weeklyTasks()->delete();
        AttendanceLog::where('student_id', $student->id)->delete();
        Placement::withoutGlobalScopes()->where('student_id', $student->id)->delete();
        RequirementSubmission::withoutGlobalScopes()->where('student_id', $student->id)->delete();
        Evaluation::withoutGlobalScopes()->where('student_id', $student->id)->delete();
        CompanyRating::where('student_id', $student->id)->delete();

        Placement::create([
            'student_id' => $student->id, 'company_id' => $company->id, 'status' => 'completed',
            'start_date' => $start->toDateString(), 'end_date' => $finished->toDateString(),
            'awaiting_start' => false, 'logs_activated_at' => $start, 'activated_by' => $supervisor->id,
        ]);

        // Attendance: full days, all verified, until the required hours are reached
        $needed = max(0, $required - $carried);
        $date   = $start->copy();
        while ($needed > 0 && $date->lt($finished)) {
            if (WorkCalendar::isWorkday($date)) {
                $hours = min(8, $needed);
                AttendanceLog::create([
                    'student_id' => $student->id, 'log_date' => $date->toDateString(),
                    'time_in' => '07:55:00', 'time_out' => $hours >= 8 ? '16:55:00' : sprintf('%02d:55:00', 7 + $hours),
                    'hours' => $hours, 'status' => 'present', 'verified_at' => $date->copy()->addDay(), 'verified_by' => $supervisor->id,
                ]);
                $needed -= $hours;
            }
            $date->addDay();
        }

        // Weekly tasks: all approved
        for ($i = 0; $i < $weeks; $i++) {
            $starts = $start->copy()->addWeeks($i);
            $due    = $starts->copy()->addDays(6);
            WeeklyTask::create([
                'student_id' => $student->id, 'assigned_by' => $supervisor->id, 'week_no' => $i + 1,
                'title' => self::TITLES[$i % count(self::TITLES)], 'body' => 'Work on this week\'s objectives with your supervisor and document what you did.',
                'starts_on' => $starts, 'due_on' => $due, 'hours' => $i === $weeks - 1 ? max(0, $required - 40 * ($weeks - 1)) : 40,
                'status' => 'approved', 'proof_type' => 'file_or_link', 'proof_link' => 'https://example.com/proof/week-' . ($i + 1),
                'submitted_at' => $due->copy()->subDay(), 'approved_at' => $due->copy()->addDay(),
            ]);
        }

        // Requirements: everything for this program is approved (before, during and after OJT)
        Requirement::with('programs')->get()->filter(fn (Requirement $r) => $r->appliesTo($student))->each(function (Requirement $req) use ($student, $start, $finished) {
            $periods = $req->recurrence === 'none' ? [''] : RequirementSchedule::periods($req, $start, $finished->copy()->addMonths(2));
            foreach ($periods ?: [''] as $period) {
                RequirementSubmission::withoutGlobalScopes()->create([
                    'requirement_id' => $req->id, 'student_id' => $student->id, 'period' => $period, 'status' => 'approved',
                    'submitted_at' => $start->copy()->subDays(3), 'reviewed_at' => $start->copy()->subDays(2),
                ]);
            }
        });

        // Evaluation from the company supervisor, already reviewed
        Evaluation::withoutGlobalScopes()->create([
            'student_id' => $student->id, 'term' => 'midterm', 'evaluator_name' => $supervisor->first_name . ' ' . $supervisor->last_name,
            'status' => EvaluationStatus::Reviewed, 'score' => 4.7, 'submitted_on' => $finished->copy()->subDays(2), 'due_on' => $finished->copy()->subDays(2),
            'comment' => 'Reliable, curious and quick to pick up new tools. Delivered every task on time.',
            'recommendation' => 'Highly recommended',
        ]);

        CompanyRating::create([
            'company_id' => $company->id, 'student_id' => $student->id, 'score' => 5,
            'comment' => 'Supportive mentors and real projects. I learned a lot.', 'batch' => $finished->format('Y'),
        ]);

        app(ProgressForecast::class)->syncHours($student->fresh());
        $student->forceFill(['risk_level' => 'on_track', 'completed_at' => $finished, 'completed_by' => null])->save();

        $this->command?->info('Seeded Carlo Completed (OJT completed): completed@student.test / password.');
    }
}

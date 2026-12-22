<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** [table, columns, index name]: columns the lists, filters and reports sort or filter by (NFR-07) */
    private const INDEXES = [
        ['students', ['last_name', 'first_name'], 'students_name_index'],
        ['students', ['risk_level'], 'students_risk_level_index'],
        ['students', ['completed_at'], 'students_completed_at_index'],
        ['placements', ['status', 'student_id'], 'placements_status_student_index'],
        ['requirement_submissions', ['status'], 'requirement_submissions_status_index'],
        ['applications', ['status', 'company_id'], 'applications_status_company_index'],
        ['attendance_logs', ['log_date'], 'attendance_logs_log_date_index'],
        ['weekly_tasks', ['status', 'due_on'], 'weekly_tasks_status_due_index'],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as [$table, $columns, $name]) {
            if (Schema::hasTable($table) && Schema::hasColumns($table, $columns) && ! Schema::hasIndex($table, $name)) {
                Schema::table($table, fn (Blueprint $t) => $t->index($columns, $name));
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as [$table, , $name]) {
            if (Schema::hasTable($table) && Schema::hasIndex($table, $name)) {
                Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
            }
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Time in / out and a status for each attendance log
        Schema::table('attendance_logs', function (Blueprint $table) {
            $table->time('time_in')->nullable()->after('log_date');
            $table->time('time_out')->nullable()->after('time_in');
            $table->string('status')->default('present')->after('hours');   // present | late | absent
            $table->boolean('is_flagged')->default(false)->after('verified_by');
            $table->string('note')->nullable()->after('is_flagged');
        });

        // What a student sees when browsing partner companies
        Schema::table('companies', function (Blueprint $table) {
            $table->string('city')->nullable();
            $table->string('work_mode')->default('On-site');                // On-site | Hybrid | Remote
            $table->text('about')->nullable();
            $table->json('focus')->nullable();                              // ["Web Development", "UI/UX"]
        });

        // Weekly tasks given to an intern by the company, with the intern's proof of work
        Schema::create('weekly_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('week_no');
            $table->string('title');
            $table->text('body')->nullable();
            $table->date('starts_on');
            $table->date('due_on');
            $table->unsignedSmallInteger('hours')->default(40);
            $table->string('status')->default('upcoming')->index();         // upcoming | in_progress | submitted | revision | approved
            $table->string('proof_type')->default('file_or_link');          // file_or_link | file_only | link_only | none
            $table->string('proof_path')->nullable();
            $table->string('proof_link')->nullable();
            $table->text('proof_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('feedback')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'week_no']);
        });

        // One accomplishment line per working day of a week (feeds the printable weekly report)
        Schema::create('task_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weekly_task_id')->constrained()->cascadeOnDelete();
            $table->date('entry_date');
            $table->text('body');
            $table->decimal('hours', 3, 1)->default(8);
            $table->timestamps();
            $table->unique(['weekly_task_id', 'entry_date']);
        });

        // A student's application to a partner company
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending')->index();          // pending | approved | declined
            $table->text('message')->nullable();
            $table->string('intent_path')->nullable();
            $table->string('letter_path')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'company_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
        Schema::dropIfExists('task_entries');
        Schema::dropIfExists('weekly_tasks');

        Schema::table('companies', fn (Blueprint $t) => $t->dropColumn(['city', 'work_mode', 'about', 'focus']));
        Schema::table('attendance_logs', fn (Blueprint $t) => $t->dropColumn(['time_in', 'time_out', 'status', 'is_flagged', 'note']));
    }
};

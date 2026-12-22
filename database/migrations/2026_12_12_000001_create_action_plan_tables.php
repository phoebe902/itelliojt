<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per student per day: the concern score, the level and WHY (kept so we can show a trend)
        Schema::create('risk_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('snapshot_date');
            $table->string('level');                                   // on_track | medium | high
            $table->unsignedTinyInteger('score')->default(0);          // 0-100, higher = more concern
            $table->decimal('coverage', 6, 2)->default(0);             // % of the remaining hours the pace will cover
            $table->decimal('hours_short', 7, 1)->default(0);          // hours missing by the end date at the current pace
            $table->date('projected_finish')->nullable();
            $table->json('reasons')->nullable();                       // [{key, label, detail, weight}]
            $table->timestamps();

            $table->unique(['student_id', 'snapshot_date']);
        });

        // The plan a student agrees to follow to get back on track
        Schema::create('action_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('active')->index();      // pending | active | completed | closed | abandoned | declined
            $table->string('level_at_start');
            $table->unsignedTinyInteger('score_at_start')->default(0);
            $table->json('reasons')->nullable();                       // what the plan responds to: [{key, label}]
            $table->date('started_on');
            $table->date('review_on');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('coordinator_note')->nullable();
            $table->string('outcome')->nullable();                     // helped | not_helped | abandoned | declined
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('action_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('action_plan_id')->constrained()->cascadeOnDelete();
            $table->string('action_key');                              // a key of ActionCatalog, or "custom"
            $table->string('label');
            $table->string('metric');                                  // how it is measured (see ActionPlans::measure)
            $table->decimal('target', 7, 1)->default(0);
            $table->decimal('baseline', 7, 1)->default(0);             // the value when the plan started
            $table->date('due_on');
            $table->string('status')->default('open');                 // open | done | missed
            $table->string('note')->nullable();                        // the student's own wording for a custom action
            $table->boolean('required_by_coordinator')->default(false);
            $table->timestamp('marked_done_at')->nullable();           // student says they did it (manual actions)
            $table->timestamp('confirmed_at')->nullable();             // coordinator confirms (manual actions)
            $table->timestamps();
        });

        // A student asking the company supervisor to move a weekly task's due date
        Schema::create('task_reschedule_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weekly_task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('current_due_on');
            $table->date('proposed_due_on');
            $table->text('reason');
            $table->string('status')->default('pending')->index();     // pending | approved | declined
            $table->text('response')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_reschedule_requests');
        Schema::dropIfExists('action_plan_items');
        Schema::dropIfExists('action_plans');
        Schema::dropIfExists('risk_snapshots');
    }
};

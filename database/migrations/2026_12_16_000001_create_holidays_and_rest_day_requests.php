<?php

use App\Models\Holiday;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name');
            $table->string('type', 20)->default('regular');   // regular | special | local
            $table->timestamps();
        });

        Schema::create('rest_day_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('work_date');
            $table->string('reason', 300);
            $table->string('risk_level', 20);                   // the student's forecast level when asking
            $table->string('status', 20)->default('pending');   // pending | approved | declined
            $table->string('response', 300)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'work_date']);
        });

        // Standard national holidays for the next few years. Skipped under test so tests control their own calendar.
        if (! app()->runningUnitTests()) {
            foreach ([2026, 2027, 2028] as $year) {
                Holiday::seedYear($year);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rest_day_requests');
        Schema::dropIfExists('holidays');
    }
};

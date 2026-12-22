<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catchup_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('plan');                       // standard | longer | weekend
            $table->string('schedule')->nullable();       // human-readable, e.g. "5 weekdays × 10 h"
            $table->date('expected_finish')->nullable();
            $table->string('status')->default('pending'); // pending | accepted | declined
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catchup_plans');
    }
};

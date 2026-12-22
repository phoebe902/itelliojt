<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A requirement with no rows here applies to every program (unchanged behaviour).
        // With rows, it applies only to those programs, optionally with its own deadline per program (FR-03).
        Schema::create('program_requirement', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requirement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->date('due_on')->nullable();
            $table->timestamps();

            $table->unique(['requirement_id', 'program_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_requirement');
    }
};

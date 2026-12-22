<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('score');          // 1 to 5
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'student_id']);  // one rating per intern per company, editable
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_ratings');
    }
};

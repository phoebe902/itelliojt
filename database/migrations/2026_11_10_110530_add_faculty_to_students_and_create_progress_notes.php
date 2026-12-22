<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('students', 'faculty_id')){
            Schema::table('students', function (Blueprint $table){
                $table->foreignId('faculty_id')->nullable()->constrained('users')->nullOnDelete();
            });

        }

        Schema::create('progress_notes', function(Blueprint $table){
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->boolean('is_flagged')->default(false);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('progress_notes');
        if(Schema::hasColumn('students', 'faculty_id')){
            Schema::table('students', function (Blueprint $table){
                $table->dropConstrainedForeignId('faculty_id');
            });
        }
    }
};

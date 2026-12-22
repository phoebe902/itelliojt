<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Hours rendered before the student's attendance was tracked in this system
            $table->unsignedSmallInteger('carried_hours')->default(0);
        });

        // Existing students keep the hours they already have
        DB::table('students')->update(['carried_hours' => DB::raw('rendered_hours')]);
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('carried_hours');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_ratings', function (Blueprint $table) {
            // Ratings from earlier batches (before this system) have no student record behind them, just the batch they came from
            $table->foreignId('student_id')->nullable()->change();
            $table->string('batch', 60)->nullable()->after('comment');   // e.g. "AY 2025-2026"
        });
    }

    public function down(): void
    {
        Schema::table('company_ratings', fn (Blueprint $t) => $t->dropColumn('batch'));
    }
};

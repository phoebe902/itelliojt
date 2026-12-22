<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A supervisor can lock a week's due date (client deadlines, events): interns cannot ask to move it
        Schema::table('weekly_tasks', function (Blueprint $table) {
            $table->boolean('is_fixed')->default(false)->after('due_on');
        });
    }

    public function down(): void
    {
        Schema::table('weekly_tasks', function (Blueprint $table) {
            $table->dropColumn('is_fixed');
        });
    }
};

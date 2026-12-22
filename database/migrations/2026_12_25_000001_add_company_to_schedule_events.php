<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedule_events', function (Blueprint $table) {
            // Set when a company supervisor made the event: it is then shared with the faculty and coordinators of that company's interns
            $table->foreignId('company_id')->nullable()->after('created_by')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('schedule_events', fn (Blueprint $t) => $t->dropConstrainedForeignId('company_id'));
    }
};

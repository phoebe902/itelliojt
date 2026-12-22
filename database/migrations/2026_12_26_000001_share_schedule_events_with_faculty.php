<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An earlier build tied events to a company; sharing is done by coordinators instead
        if (Schema::hasColumn('schedule_events', 'company_id')) {
            Schema::table('schedule_events', fn (Blueprint $t) => $t->dropConstrainedForeignId('company_id'));
        }

        Schema::table('schedule_events', function (Blueprint $table) {
            // A coordinator's event that also shows on faculty supervisors' calendars (meetings, pre-departure orientations...)
            $table->boolean('shared')->default(false)->after('created_by');
            $table->foreignId('college_id')->nullable()->after('shared')->constrained()->nullOnDelete();   // the coordinator's college
            $table->foreignId('program_id')->nullable()->after('college_id')->constrained()->nullOnDelete(); // limit to one program's faculty
        });
    }

    public function down(): void
    {
        Schema::table('schedule_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('program_id');
            $table->dropConstrainedForeignId('college_id');
            $table->dropColumn('shared');
        });
    }
};

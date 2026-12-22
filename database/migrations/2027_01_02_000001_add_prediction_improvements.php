<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risk_snapshots', function (Blueprint $table) {
            $table->string('previous_level', 20)->nullable();   // the level on the snapshot before this one
            $table->boolean('worsened')->default(false);        // true on the day the level got worse (the alert fires on this, not every day)
            $table->string('confidence', 10)->nullable();       // low | medium | high
        });

        Schema::table('students', function (Blueprint $table) {
            // A level set by hand holds for a while instead of being overwritten by the next nightly run
            $table->string('risk_override_level', 20)->nullable();
            $table->date('risk_override_until')->nullable();
            $table->unsignedBigInteger('risk_override_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('risk_snapshots', fn (Blueprint $t) => $t->dropColumn(['previous_level', 'worsened', 'confidence']));
        Schema::table('students', fn (Blueprint $t) => $t->dropColumn(['risk_override_level', 'risk_override_until', 'risk_override_by']));
    }
};

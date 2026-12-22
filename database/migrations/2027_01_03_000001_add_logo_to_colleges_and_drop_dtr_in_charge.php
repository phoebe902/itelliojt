<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('colleges', function (Blueprint $table) {
            $table->string('logo_path')->nullable();   // uploaded by the college's coordinator; printed on accomplishment reports
        });

        // The DTR "In Charge" name is now chosen per DTR, on the student's DTR preview
        if (Schema::hasColumn('companies', 'dtr_in_charge')) {
            Schema::table('companies', fn (Blueprint $t) => $t->dropColumn('dtr_in_charge'));
        }
    }

    public function down(): void
    {
        Schema::table('colleges', fn (Blueprint $t) => $t->dropColumn('logo_path'));
        Schema::table('companies', fn (Blueprint $t) => $t->string('dtr_in_charge', 120)->nullable());
    }
};

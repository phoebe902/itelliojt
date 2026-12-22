<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            // ITIP-3 form extras: {"outcomes": {key: skilled|passed|not_suited|na}, "periods": {key: text},
            //                      "comments": {tasks|performance|attitude: text}, "suitability": very_well|...}
            $table->json('details')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('evaluations', fn (Blueprint $t) => $t->dropColumn('details'));
    }
};

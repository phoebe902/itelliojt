<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->json('ratings')->nullable();            // {"technical": 5, "attitude": 4, ...}
            $table->text('comment')->nullable();
            $table->string('recommendation')->nullable();   // yes | reservation | no
        });
    }

    public function down(): void
    {
        Schema::table('evaluations', fn (Blueprint $t) => $t->dropColumn(['ratings', 'comment', 'recommendation']));
    }
};

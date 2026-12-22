<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catchup_plans', function (Blueprint $table) {
            $table->json('proposal')->nullable();                 // the rearranged weeks the system worked out for this plan
            $table->string('response', 300)->nullable();          // the company supervisor's reply
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('catchup_plans', function (Blueprint $table) {
            $table->dropColumn(['proposal', 'response', 'decided_by', 'decided_at']);
        });
    }
};

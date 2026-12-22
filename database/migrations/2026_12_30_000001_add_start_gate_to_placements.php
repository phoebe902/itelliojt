<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('placements', function (Blueprint $table) {
            // New placements wait for the company supervisor to set the start date; older ones stay open (default false)
            $table->boolean('awaiting_start')->default(false)->after('status');
            $table->timestamp('logs_activated_at')->nullable()->after('awaiting_start');
            $table->foreignId('activated_by')->nullable()->after('logs_activated_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('placements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('activated_by');
            $table->dropColumn(['logs_activated_at', 'awaiting_start']);
        });
    }
};

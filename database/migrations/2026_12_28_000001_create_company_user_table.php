<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A faculty supervisor follows the interns placed at the companies listed here (instead of whole programs)
        Schema::create('company_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'user_id']);
        });

        // Keep existing assignments: a supervisor takes the companies where their current interns are placed
        DB::table('students')->whereNotNull('faculty_id')->whereNotNull('company_id')
            ->select('faculty_id', 'company_id')->distinct()->get()
            ->each(fn ($r) => DB::table('company_user')->insertOrIgnore([
                'company_id' => $r->company_id, 'user_id' => $r->faculty_id, 'created_at' => now(), 'updated_at' => now(),
            ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('company_user');
    }
};

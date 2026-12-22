<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('college_company', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['college_id', 'company_id']);
        });

        // Keep today's placements valid: a company is a partner of every college that already has interns there
        $rows = DB::table('students')
            ->join('programs', 'programs.id', '=', 'students.program_id')
            ->whereNotNull('students.company_id')->whereNotNull('programs.college_id')
            ->select('programs.college_id', 'students.company_id')->distinct()->get();

        foreach ($rows as $r) {
            DB::table('college_company')->insert([
                'college_id' => $r->college_id, 'company_id' => $r->company_id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('college_company');
    }
};

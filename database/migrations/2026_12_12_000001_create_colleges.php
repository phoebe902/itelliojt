<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colleges', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->unsignedSmallInteger('required_hours')->default(486);   // OJT hours for every program of this college
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('programs', function (Blueprint $table) {
            $table->foreignId('college_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('required_hours')->nullable()->default(null)->change();   // null = use the college's hours
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('college_id')->nullable()->constrained()->nullOnDelete();   // coordinators and department heads
        });

        Schema::create('program_user', function (Blueprint $table) {   // faculty supervisors <-> programs
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['program_id', 'user_id']);
        });

        // Existing data: turn each distinct "department" text into a college
        $stop = ['of', 'and', 'the', 'for'];
        foreach (DB::table('programs')->whereNotNull('department')->distinct()->pluck('department') as $name) {
            $words = array_filter(preg_split('/[\s,]+/', $name), fn ($w) => ! in_array(strtolower($w), $stop, true));
            $code  = strtoupper(Str::limit(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), $words)), 12, ''));
            $hours = (int) (DB::table('programs')->where('department', $name)->value('required_hours') ?: 486);
            $id    = DB::table('colleges')->insertGetId([
                'code' => $code . (DB::table('colleges')->where('code', $code)->exists() ? '2' : ''),
                'name' => $name, 'required_hours' => $hours, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('programs')->where('department', $name)->update(['college_id' => $id]);
            DB::table('programs')->where('department', $name)->where('required_hours', $hours)->update(['required_hours' => null]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('program_user');
        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('college_id'));
        Schema::table('programs', fn (Blueprint $t) => $t->dropConstrainedForeignId('college_id'));
        Schema::dropIfExists('colleges');
    }
};

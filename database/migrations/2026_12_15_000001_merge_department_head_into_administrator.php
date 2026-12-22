<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The department head role no longer exists: those accounts become administrators.
     * Administrators are not tied to a college, so the college link is cleared.
     */
    public function up(): void
    {
        DB::table('users')->where('role', 'department_head')->update(['role' => 'administrator', 'college_id' => null]);
    }

    public function down(): void
    {
        // Not reversible: there is no record of which administrators used to be department heads.
    }
};

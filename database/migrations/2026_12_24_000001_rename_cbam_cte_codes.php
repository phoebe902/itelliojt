<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // College codes are CBM (Business) and COE (Education). Skip a rename if the new code is already taken.
        foreach (['CBAM' => 'CBM', 'CTE' => 'COE'] as $old => $new) {
            if (! DB::table('colleges')->where('code', $new)->exists()) {
                DB::table('colleges')->where('code', $old)->update(['code' => $new]);
            }
        }
    }

    public function down(): void
    {
        // Intentionally left as is
    }
};

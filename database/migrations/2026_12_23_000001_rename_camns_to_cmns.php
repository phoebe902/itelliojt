<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // The college is "College of Mathematics and Natural Sciences" (CMNS), not CAMNS
        if (! DB::table('colleges')->where('code', 'CMNS')->exists()) {
            DB::table('colleges')->where('code', 'CAMNS')->update([
                'code' => 'CMNS',
                'name' => 'College of Mathematics and Natural Sciences',
            ]);
        }
    }

    public function down(): void
    {
        // Intentionally left as is: the old name was a mistake
    }
};

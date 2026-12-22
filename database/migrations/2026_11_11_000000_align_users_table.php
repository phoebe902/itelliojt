<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The app signs people in with `username` and shows first/last name, but the
 * original users table only had `name`. This makes a fresh `migrate` produce
 * the same columns the code expects. Safe to run on a DB that already has them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username')->nullable()->unique()->after('id');
            }
        });

        if (Schema::hasColumn('users', 'name')) {
            Schema::table('users', fn (Blueprint $table) => $table->string('name')->nullable()->change());
        }
    }

    public function down(): void
    {
        // intentionally left empty: dropping these columns would break sign-in
    }
};

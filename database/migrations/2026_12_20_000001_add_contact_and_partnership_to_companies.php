<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            // Contact details (FR-05)
            $table->string('contact_email', 120)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->string('address', 255)->nullable();
            // Partnership / agreement details
            $table->string('agreement_type', 40)->nullable();   // MOA, MOU, ...
            $table->date('agreement_start')->nullable();
            $table->date('agreement_end')->nullable();
            $table->text('partnership_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('companies', fn (Blueprint $t) => $t->dropColumn([
            'contact_email', 'contact_phone', 'address', 'agreement_type', 'agreement_start', 'agreement_end', 'partnership_notes',
        ]));
    }
};

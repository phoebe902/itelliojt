<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->string('signed_pdf_path')->nullable();      // private disk, served through files.show
            $table->timestamp('signed_at')->nullable();
            $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('signer_name')->nullable();          // certificate common name
            $table->string('signer_serial')->nullable();        // certificate serial number (hex)
            $table->string('signer_issuer')->nullable();
            $table->string('signed_pdf_sha256', 64)->nullable(); // lets us tell if the stored file was altered
        });
    }

    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('signed_by');
            $table->dropColumn(['signed_pdf_path', 'signed_at', 'signer_name', 'signer_serial', 'signer_issuer', 'signed_pdf_sha256']);
        });
    }
};

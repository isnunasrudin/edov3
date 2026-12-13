<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `contact_verifications`):
     * token verifikasi kontak (OTP) dengan masa berlaku dan batas percobaan.
     */
    public function up(): void
    {
        Schema::create('contact_verifications', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('contact_id');
            $table->text('destination_snapshot');
            $table->text('token_hash');
            $table->integer('attempt_count')->default(0);
            $table->timestampTz('expires_at', 6);
            $table->timestampTz('consumed_at', 6)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
        });

        Schema::table('contact_verifications', function (Blueprint $table) {
            $table->foreign('contact_id')->references('id')->on('member_contacts')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contact_verifications');
    }
};

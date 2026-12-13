<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi.
     *
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `letter_attachments`):
     * penghubung surat ke `files` dengan peran berkas (PDF final, pindaian,
     * atau lampiran).
     */
    public function up(): void
    {
        Schema::create('letter_attachments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('letter_id');
            $table->foreignUlid('file_id');
            $table->text('role');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });

        Schema::table('letter_attachments', function (Blueprint $table) {
            $table->foreign('letter_id')->references('id')->on('letters')->restrictOnDelete();
            $table->foreign('file_id')->references('id')->on('files')->restrictOnDelete();
        });
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('letter_attachments');
    }
};

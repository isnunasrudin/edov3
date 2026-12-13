<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi.
     *
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `training_types`):
     * jenis pengkaderan formal dan non-formal.
     */
    public function up(): void
    {
        Schema::create('training_types', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->text('code')->unique();
            $table->text('type');
            $table->text('name');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_types');
    }
};

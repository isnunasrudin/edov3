<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi.
     *
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `addresses`): pohon
     * wilayah asiklik dengan `code` unik sebagai kunci alami.
     */
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('parent_id')->nullable();
            $table->text('code')->unique();
            $table->text('name');
            $table->text('level');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->index(['parent_id', 'code'], 'addresses_parent_code_idx');
        });

        // FK induk ditambahkan setelah primary key ada: `->primary()` pada
        // kolom ULID dikompilasi sebagai ALTER terpisah, jadi FK yang mereferensikan diri sendiri
        // tidak boleh disertakan di dalam Schema::create().
        Schema::table('addresses', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('addresses')->restrictOnDelete();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE addresses ADD CONSTRAINT addresses_parent_not_self CHECK (parent_id <> id)');
        }
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};

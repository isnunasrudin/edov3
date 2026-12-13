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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `registered_letter_numbers`):
     * nomor yang sudah tercatat per pimpinan dan arah, dipakai untuk mendeteksi
     * duplikat tanpa bergantung pada seri otomatis.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('registered_letter_numbers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('letter_id');
            $table->foreignUlid('organizational_unit_id');
            $table->text('direction');
            $table->text('normalized_number');
            $table->timestampTz('created_at', 6)->useCurrent();

            $table->unique(['organizational_unit_id', 'direction', 'normalized_number']);
        });

        Schema::table('registered_letter_numbers', function (Blueprint $table) {
            $table->foreign('letter_id')->references('id')->on('letters')->restrictOnDelete();
            $table->foreign('organizational_unit_id')->references('id')->on('organizational_units')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE registered_letter_numbers ADD CONSTRAINT registered_letter_numbers_direction_check CHECK (direction IN ('INCOMING', 'OUTGOING'))");
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('registered_letter_numbers');
    }
};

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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `letter_number_sequences`):
     * penghitung seri per unit, arah surat, kunci reset (tahun atau periode),
     * dan kunci seri (gabungan, kategori, atau kode indeks).
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('letter_number_sequences', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organizational_unit_id');
            $table->foreignUlid('leadership_term_id')->nullable();
            $table->text('direction');
            $table->text('reset_key');
            $table->text('sequence_key');
            $table->integer('last_sequence_number')->default(0);
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique(['organizational_unit_id', 'direction', 'reset_key', 'sequence_key']);
        });

        Schema::table('letter_number_sequences', function (Blueprint $table) {
            $table->foreign('organizational_unit_id')->references('id')->on('organizational_units')->restrictOnDelete();
            $table->foreign('leadership_term_id')->references('id')->on('leadership_terms')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE letter_number_sequences ADD CONSTRAINT letter_number_sequences_direction_check CHECK (direction IN ('INCOMING', 'OUTGOING'))");
            DB::statement('ALTER TABLE letter_number_sequences ADD CONSTRAINT letter_number_sequences_last_check CHECK (last_sequence_number BETWEEN 0 AND 999999)');
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('letter_number_sequences');
    }
};

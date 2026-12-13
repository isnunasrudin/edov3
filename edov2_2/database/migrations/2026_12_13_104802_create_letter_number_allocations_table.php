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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `letter_number_allocations`):
     * catatan nomor yang benar-benar diambil, termasuk aturan dan snapshot nomor.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('letter_number_allocations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('letter_id');
            $table->foreignUlid('number_sequence_id');
            $table->foreignUlid('numbering_rule_id');
            $table->integer('sequence_number');
            $table->text('full_number_snapshot');
            $table->timestampTz('created_at', 6)->useCurrent();

            $table->unique(['number_sequence_id', 'sequence_number']);
        });

        Schema::table('letter_number_allocations', function (Blueprint $table) {
            $table->foreign('letter_id')->references('id')->on('letters')->restrictOnDelete();
            $table->foreign('number_sequence_id')->references('id')->on('letter_number_sequences')->restrictOnDelete();
            $table->foreign('numbering_rule_id')->references('id')->on('letter_numbering_rules')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement('ALTER TABLE letter_number_allocations ADD CONSTRAINT letter_number_allocations_sequence_check CHECK (sequence_number BETWEEN 1 AND 999999)');
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('letter_number_allocations');
    }
};

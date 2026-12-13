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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel
     * `certificate_number_sequences`): penghitung nomor per banom, jenis, dan
     * kunci reset (tahun atau periode).
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('certificate_number_sequences', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->text('organization_code');
            $table->foreignUlid('training_type_id');
            $table->foreignUlid('leadership_term_id')->nullable();
            $table->text('reset_key');
            $table->integer('last_sequence_number')->default(0);
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique(['organization_code', 'training_type_id', 'reset_key']);
        });

        Schema::table('certificate_number_sequences', function (Blueprint $table) {
            $table->foreign('organization_code')->references('code')->on('organizations')->restrictOnDelete();
            $table->foreign('training_type_id')->references('id')->on('training_types')->restrictOnDelete();
            $table->foreign('leadership_term_id')->references('id')->on('leadership_terms')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement('ALTER TABLE certificate_number_sequences ADD CONSTRAINT certificate_number_sequences_last_check CHECK (last_sequence_number BETWEEN 0 AND 999999)');
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificate_number_sequences');
    }
};

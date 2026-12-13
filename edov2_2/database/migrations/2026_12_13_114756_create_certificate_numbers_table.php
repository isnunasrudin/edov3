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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `certificate_numbers`):
     * satu nomor aktif per pendaftaran, nomor unik per banom setelah
     * dinormalisasi, dan nomor yang dibatalkan tetap tersimpan.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('certificate_numbers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('enrollment_id');
            $table->text('organization_code');
            $table->foreignUlid('numbering_rule_id')->nullable();
            $table->foreignUlid('number_sequence_id')->nullable();
            $table->text('number');
            $table->date('issue_date');
            $table->integer('sequence_number')->nullable();
            $table->timestampTz('voided_at', 6)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique(['number_sequence_id', 'sequence_number']);
        });

        Schema::table('certificate_numbers', function (Blueprint $table) {
            $table->foreign('enrollment_id')->references('id')->on('training_enrollments')->restrictOnDelete();
            $table->foreign('organization_code')->references('code')->on('organizations')->restrictOnDelete();
            $table->foreign('numbering_rule_id')->references('id')->on('certificate_numbering_rules')->restrictOnDelete();
            $table->foreign('number_sequence_id')->references('id')->on('certificate_number_sequences')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement('ALTER TABLE certificate_numbers ADD CONSTRAINT certificate_numbers_pair_check CHECK ((number_sequence_id IS NULL) = (sequence_number IS NULL))');
            DB::statement('ALTER TABLE certificate_numbers ADD CONSTRAINT certificate_numbers_rule_pair_check CHECK ((number_sequence_id IS NULL) = (numbering_rule_id IS NULL))');
            DB::statement('ALTER TABLE certificate_numbers ADD CONSTRAINT certificate_numbers_sequence_check CHECK (sequence_number BETWEEN 1 AND 999999)');
            DB::statement('CREATE UNIQUE INDEX certificate_numbers_one_active ON certificate_numbers (enrollment_id) WHERE voided_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX certificate_numbers_normalized_unique ON certificate_numbers (organization_code, lower(btrim(number)))');
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificate_numbers');
    }
};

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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `letter_numbering_rules`):
     * aturan format dan cakupan seri per banom, atau per kode indeks untuk
     * Surat Bersama. Versi lama tetap disimpan sebagai riwayat.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('letter_numbering_rules', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('index_code_id')->nullable();
            $table->text('scope');
            $table->text('number_format');
            $table->text('sequence_scope');
            $table->text('reset_policy');
            $table->integer('minimum_digits');
            $table->integer('version');
            $table->timestampTz('created_at', 6)->useCurrent();

            $table->unique(['scope', 'index_code_id', 'version']);
        });

        Schema::table('letter_numbering_rules', function (Blueprint $table) {
            $table->foreign('index_code_id')->references('id')->on('letter_index_codes')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE letter_numbering_rules ADD CONSTRAINT letter_numbering_rules_scope_check CHECK (scope IN ('IPNU', 'IPPNU', 'JOINT'))");
            DB::statement("ALTER TABLE letter_numbering_rules ADD CONSTRAINT letter_numbering_rules_sequence_scope_check CHECK (sequence_scope IN ('COMBINED', 'CATEGORY', 'INDEX_CODE'))");
            DB::statement("ALTER TABLE letter_numbering_rules ADD CONSTRAINT letter_numbering_rules_reset_policy_check CHECK (reset_policy IN ('YEAR', 'TERM'))");
            DB::statement('ALTER TABLE letter_numbering_rules ADD CONSTRAINT letter_numbering_rules_digits_check CHECK (minimum_digits BETWEEN 1 AND 6)');
            DB::statement('ALTER TABLE letter_numbering_rules ADD CONSTRAINT letter_numbering_rules_version_check CHECK (version >= 1)');
            DB::statement('CREATE UNIQUE INDEX letter_numbering_rules_default_version_unique ON letter_numbering_rules (scope, version) WHERE index_code_id IS NULL');
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('letter_numbering_rules');
    }
};

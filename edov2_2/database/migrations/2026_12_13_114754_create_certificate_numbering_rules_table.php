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
     * `certificate_numbering_rules`): format nomor sertifikat per banom.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('certificate_numbering_rules', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->text('organization_code');
            $table->integer('version');
            $table->text('number_format');
            $table->text('reset_policy');
            $table->integer('minimum_digits');
            $table->timestampTz('created_at', 6)->useCurrent();

            $table->unique(['organization_code', 'version']);
        });

        Schema::table('certificate_numbering_rules', function (Blueprint $table) {
            $table->foreign('organization_code')->references('code')->on('organizations')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE certificate_numbering_rules ADD CONSTRAINT certificate_numbering_rules_reset_check CHECK (reset_policy IN ('YEAR', 'TERM'))");
            DB::statement('ALTER TABLE certificate_numbering_rules ADD CONSTRAINT certificate_numbering_rules_version_check CHECK (version >= 1)');
            DB::statement('ALTER TABLE certificate_numbering_rules ADD CONSTRAINT certificate_numbering_rules_digits_check CHECK (minimum_digits BETWEEN 1 AND 6)');
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificate_numbering_rules');
    }
};

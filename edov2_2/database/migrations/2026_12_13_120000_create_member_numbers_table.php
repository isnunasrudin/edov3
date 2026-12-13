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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `member_numbers`): NIA
     * unik per banom, satu nomor aktif per anggota, nomor yang dicabut tetap
     * tersimpan.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('member_numbers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('member_id');
            $table->text('organization_code');
            $table->text('number');
            $table->text('source');
            $table->timestampTz('issued_at', 6);
            $table->timestampTz('revoked_at', 6)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();

            $table->unique(['organization_code', 'number']);
        });

        Schema::table('member_numbers', function (Blueprint $table) {
            $table->foreign('member_id')->references('id')->on('members')->restrictOnDelete();
            $table->foreign('organization_code')->references('code')->on('organizations')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE member_numbers ADD CONSTRAINT member_numbers_source_check CHECK (source IN ('MANUAL', 'IMPORT', 'SYNC'))");
            DB::statement('CREATE UNIQUE INDEX member_numbers_one_active ON member_numbers (member_id) WHERE revoked_at IS NULL');
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_numbers');
    }
};

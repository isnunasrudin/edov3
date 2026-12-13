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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `memberships`): satu
     * baris per anggota per periode; pengurus eksternal menyimpan nama historis.
     */
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('leadership_term_id');
            $table->foreignUlid('member_id')->nullable();
            $table->foreignUlid('position_type_id');
            $table->text('historical_name')->nullable();
            $table->text('status');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique(['leadership_term_id', 'member_id']);
        });

        Schema::table('memberships', function (Blueprint $table) {
            $table->foreign('leadership_term_id')->references('id')->on('leadership_terms')->restrictOnDelete();
            $table->foreign('member_id')->references('id')->on('members')->restrictOnDelete();
            $table->foreign('position_type_id')->references('id')->on('position_types')->restrictOnDelete();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE memberships ADD CONSTRAINT memberships_identity_present CHECK (member_id IS NOT NULL OR NULLIF(btrim(historical_name), '') IS NOT NULL)");
        }
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};

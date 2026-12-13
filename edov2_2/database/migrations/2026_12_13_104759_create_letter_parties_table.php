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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `letter_parties`):
     * pihak manual menyimpan nama pada `name_snapshot` dengan unit null.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('letter_parties', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('letter_id');
            $table->foreignUlid('organizational_unit_id')->nullable();
            $table->text('party_role');
            $table->string('name_snapshot', 255);
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique(['letter_id', 'organizational_unit_id', 'party_role']);
            $table->index(['organizational_unit_id', 'party_role'], 'letter_parties_organization_idx');
        });

        Schema::table('letter_parties', function (Blueprint $table) {
            $table->foreign('letter_id')->references('id')->on('letters')->restrictOnDelete();
            $table->foreign('organizational_unit_id')->references('id')->on('organizational_units')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE letter_parties ADD CONSTRAINT letter_parties_role_check CHECK (party_role IN ('SENDER', 'RECIPIENT'))");
            DB::statement("ALTER TABLE letter_parties ADD CONSTRAINT letter_parties_name_check CHECK (btrim(name_snapshot) <> '')");
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('letter_parties');
    }
};

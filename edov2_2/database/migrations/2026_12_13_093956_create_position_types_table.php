<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `position_types`).
     * Sumber prototipe adalah Data Master "Jenis Jabatan" (`seedJenisJabatan`).
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('position_types', function (Blueprint $table) use ($isPostgres) {
            $table->ulid('id')->primary();
            $table->foreignUlid('role_id')->nullable();
            $isPostgres
                ? $table->text('organization_code')->collation('C')
                : $table->text('organization_code');
            $table->text('code');
            $table->text('name');
            $table->text('category');
            $table->text('type');
            $table->boolean('allows_multiple_holders');
            $table->boolean('restricted_to_village_or_institution_units');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(10);
            $table->boolean('is_default')->default(false);
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique(['organization_code', 'code']);
        });

        Schema::table('position_types', function (Blueprint $table) {
            $table->foreign('role_id')->references('id')->on('roles')->restrictOnDelete();
            $table->foreign('organization_code')->references('code')->on('organizations')->restrictOnDelete();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            // Hanya jabatan bertipe Anggota yang boleh menjadi default, dan tiap
            // banom hanya boleh punya satu. Default dipakai untuk mengisi
            // jabatan anggota otomatis pada unit PK/PR.
            DB::statement("ALTER TABLE position_types ADD CONSTRAINT position_types_default_is_member CHECK (NOT is_default OR type = 'Anggota')");
            DB::statement('CREATE UNIQUE INDEX position_types_one_default_per_organization ON position_types (organization_code) WHERE is_default');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('position_types');
    }
};

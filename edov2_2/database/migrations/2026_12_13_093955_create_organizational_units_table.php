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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `organizational_units`).
     * Unit organisasi adalah pimpinan pada prototipe: PP/PW/PC/PCI/PAC/PK/PR.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('organizational_units', function (Blueprint $table) use ($isPostgres) {
            $table->ulid('id')->primary();
            $table->foreignUlid('address_id')->nullable();
            $table->foreignUlid('parent_id')->nullable();
            $isPostgres
                ? $table->text('organization_code')->collation('C')
                : $table->text('organization_code');
            $table->text('level');
            $table->text('legacy_name')->nullable();
            $table->text('secretariat_address')->nullable();
            $table->foreignUlid('logo_file_id')->nullable();
            $table->jsonb('official_channels')->default('{}');
            $table->timestampTz('archived_at', 6)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique(['address_id', 'organization_code']);
            $table->index(['organization_code', 'address_id'], 'organizational_units_organization_address_idx');
        });

        // Semua FK ditambahkan setelah primary key ada (lihat catatan pada
        // migrasi `addresses`): `->primary()` pada ULID adalah ALTER terpisah.
        Schema::table('organizational_units', function (Blueprint $table) {
            $table->foreign('address_id')->references('id')->on('addresses')->restrictOnDelete();
            $table->foreign('logo_file_id')->references('id')->on('files')->restrictOnDelete();
            $table->foreign('organization_code')->references('code')->on('organizations')->restrictOnDelete();
            $table->foreign('parent_id')->references('id')->on('organizational_units')->restrictOnDelete();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE organizational_units ADD CONSTRAINT organizational_units_parent_not_self CHECK (parent_id <> id)');
            DB::statement('ALTER TABLE organizational_units ADD CONSTRAINT organizational_units_identity_present CHECK (address_id IS NOT NULL OR legacy_name IS NOT NULL)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organizational_units');
    }
};

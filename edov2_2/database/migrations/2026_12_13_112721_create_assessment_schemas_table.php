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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `assessment_schemas`):
     * komponen penilaian untuk satu jenis pengkaderan, dapat dibatasi ke satu
     * materi. Salinan komponen disimpan pada penugasan materi per event.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('assessment_schemas', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('training_type_id');
            $table->foreignUlid('training_material_id')->nullable();
            $table->jsonb('components');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });

        Schema::table('assessment_schemas', function (Blueprint $table) {
            $table->foreign('training_type_id')->references('id')->on('training_types')->restrictOnDelete();
            $table->foreign('training_material_id')->references('id')->on('training_materials')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE assessment_schemas ADD CONSTRAINT assessment_schemas_components_check CHECK (jsonb_typeof(components) = 'array')");
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_schemas');
    }
};

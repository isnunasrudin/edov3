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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `training_materials`):
     * katalog materi beserta nama per gender. Skema penilaian disimpan
     * terpisah di `assessment_schemas`.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('training_materials', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->text('code')->unique();
            $table->text('name');
            $table->jsonb('names_by_gender');
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE training_materials ADD CONSTRAINT training_materials_names_check CHECK (jsonb_typeof(names_by_gender) = 'object')");
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_materials');
    }
};

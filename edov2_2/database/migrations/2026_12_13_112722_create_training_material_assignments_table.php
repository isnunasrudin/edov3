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
     * `training_material_assignments`): materi yang ditugaskan pada satu
     * event beserta salinan (snapshot) nama dan skema penilaiannya.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('training_material_assignments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('training_event_id');
            $table->foreignUlid('training_material_id');
            $table->integer('sort_order');
            $table->jsonb('material_snapshot');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique(['training_event_id', 'training_material_id']);
            $table->unique(['training_event_id', 'id']);
        });

        Schema::table('training_material_assignments', function (Blueprint $table) {
            $table->foreign('training_event_id')->references('id')->on('training_events')->restrictOnDelete();
            $table->foreign('training_material_id')->references('id')->on('training_materials')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE training_material_assignments ADD CONSTRAINT training_material_assignments_snapshot_check CHECK (jsonb_typeof(material_snapshot) = 'object')");
            DB::statement('ALTER TABLE training_material_assignments ADD CONSTRAINT training_material_assignments_sort_check CHECK (sort_order > 0)');
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_material_assignments');
    }
};

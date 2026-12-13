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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `material_scores`):
     * nilai satu peserta pada satu penugasan materi, beserta komponennya.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('material_scores', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('training_event_id');
            $table->foreignUlid('enrollment_id');
            $table->foreignUlid('material_assignment_id');
            $table->jsonb('component_scores');
            $table->decimal('calculated_score', 8, 3);
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique(['enrollment_id', 'material_assignment_id']);
        });

        Schema::table('material_scores', function (Blueprint $table) {
            $table->foreign('training_event_id')->references('id')->on('training_events')->restrictOnDelete();
            $table->foreign('enrollment_id')->references('id')->on('training_enrollments')->restrictOnDelete();
            $table->foreign('material_assignment_id')->references('id')->on('training_material_assignments')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE material_scores ADD CONSTRAINT material_scores_components_check CHECK (jsonb_typeof(component_scores) = 'object')");
            DB::statement('ALTER TABLE material_scores ADD CONSTRAINT material_scores_range_check CHECK (calculated_score >= 0 AND calculated_score <= 100)');
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('material_scores');
    }
};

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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `training_events`):
     * snapshot rentang predikat disalin saat event dibuat dan hanya berubah
     * lewat aksi Hitung Ulang.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('training_events', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('training_type_id');
            $table->date('start_date');
            $table->time('start_time')->nullable();
            $table->integer('duration_days');
            $table->text('location');
            $table->foreignUlid('logo_file_id')->nullable();
            $table->text('external_organizer_name')->nullable();
            $table->date('registration_start_date')->nullable();
            $table->date('registration_end_date')->nullable();
            $table->boolean('force_registration_open')->default(false);
            $table->integer('internal_capacity')->nullable();
            $table->integer('external_capacity')->nullable();
            $table->jsonb('grade_bands_snapshot');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });

        Schema::table('training_events', function (Blueprint $table) {
            $table->foreign('training_type_id')->references('id')->on('training_types')->restrictOnDelete();
            $table->foreign('logo_file_id')->references('id')->on('files')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE training_events ADD CONSTRAINT training_events_bands_array_check CHECK (jsonb_typeof(grade_bands_snapshot) = 'array')");
            DB::statement('ALTER TABLE training_events ADD CONSTRAINT training_events_duration_check CHECK (duration_days > 0)');
            DB::statement('ALTER TABLE training_events ADD CONSTRAINT training_events_internal_capacity_check CHECK (internal_capacity >= 1)');
            DB::statement('ALTER TABLE training_events ADD CONSTRAINT training_events_external_capacity_check CHECK (external_capacity >= 0)');
            DB::statement('ALTER TABLE training_events ADD CONSTRAINT training_events_registration_window_check CHECK ((registration_start_date IS NULL AND registration_end_date IS NULL) OR (registration_start_date IS NOT NULL AND registration_end_date >= registration_start_date AND registration_end_date IS NOT NULL))');
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_events');
    }
};

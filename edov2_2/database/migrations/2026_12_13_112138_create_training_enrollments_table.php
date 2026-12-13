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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `training_enrollments`):
     * satu baris per anggota per event, status pendaftaran dan penanda peserta
     * eksternal. Status `OK` wajib menetapkan `is_external`.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('training_enrollments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('training_event_id');
            $table->foreignUlid('member_id');
            $table->text('status')->default('SUBMITTED');
            $table->boolean('is_external')->nullable();
            $table->foreignUlid('certificate_file_id')->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique(['training_event_id', 'member_id']);
            $table->unique(['training_event_id', 'id']);
            $table->index(['training_event_id', 'status', 'is_external'], 'training_enrollments_capacity_idx');
        });

        Schema::table('training_enrollments', function (Blueprint $table) {
            $table->foreign('training_event_id')->references('id')->on('training_events')->restrictOnDelete();
            $table->foreign('member_id')->references('id')->on('members')->restrictOnDelete();
            $table->foreign('certificate_file_id')->references('id')->on('files')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE training_enrollments ADD CONSTRAINT training_enrollments_external_check CHECK (status <> 'OK' OR is_external IS NOT NULL)");
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_enrollments');
    }
};

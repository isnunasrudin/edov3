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
     * `training_attachments`): berkas administrasi per event, unik per
     * `(training_event_id, attachment_type, session_key)`.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('training_attachments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('training_event_id');
            $table->foreignUlid('file_id');
            $table->text('attachment_type');
            $table->text('session_key');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique(['training_event_id', 'attachment_type', 'session_key']);
        });

        Schema::table('training_attachments', function (Blueprint $table) {
            $table->foreign('training_event_id')->references('id')->on('training_events')->restrictOnDelete();
            $table->foreign('file_id')->references('id')->on('files')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE training_attachments ADD CONSTRAINT training_attachments_type_check CHECK (attachment_type IN ('tor', 'lpj', 'photo', 'other'))");
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_attachments');
    }
};

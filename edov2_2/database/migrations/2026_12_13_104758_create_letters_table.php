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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `letters`): satu baris
     * dipakai bersama oleh draf dan surat terbit. Draf wajib punya pembuat dan
     * dokumen; surat terbit wajib punya perihal dan sumber nomor.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('letters', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('template_id')->nullable();
            $table->foreignId('created_by_user_id')->nullable();
            $table->foreignUlid('draft_organizational_unit_id')->nullable();
            $table->text('status')->default('DRAFT');
            $table->jsonb('document')->nullable();
            $table->jsonb('draft_form_data')->nullable();
            $table->string('number_override', 160)->nullable();
            $table->integer('sequence_number_override')->nullable();
            $table->timestampTz('issued_at', 6)->nullable();
            $table->timestampTz('deleted_at', 6)->nullable();
            $table->foreignUlid('index_code_id')->nullable();
            $table->text('number_source')->nullable();
            $table->text('issuance_idempotency_key')->nullable()->unique();
            $table->string('full_number', 160)->nullable();
            $table->jsonb('index_code_snapshot')->nullable();
            $table->text('subject')->nullable();
            $table->date('letter_date')->nullable();
            $table->text('letterhead')->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });

        Schema::table('letters', function (Blueprint $table) {
            $table->foreign('template_id')->references('id')->on('letter_templates')->nullOnDelete();
            $table->foreign('created_by_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('draft_organizational_unit_id')->references('id')->on('organizational_units')->restrictOnDelete();
            $table->foreign('index_code_id')->references('id')->on('letter_index_codes')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE letters ADD CONSTRAINT letters_status_check CHECK (status IN ('DRAFT', 'ISSUED'))");
            DB::statement('ALTER TABLE letters ADD CONSTRAINT letters_draft_shape_check CHECK (status <> \'DRAFT\' OR (created_by_user_id IS NOT NULL AND document IS NOT NULL AND full_number IS NULL AND number_source IS NULL AND issuance_idempotency_key IS NULL AND issued_at IS NULL))');
            DB::statement('ALTER TABLE letters ADD CONSTRAINT letters_issued_shape_check CHECK (status <> \'ISSUED\' OR (subject IS NOT NULL AND btrim(subject) <> \'\' AND number_source IS NOT NULL AND deleted_at IS NULL))');
            DB::statement('ALTER TABLE letters ADD CONSTRAINT letters_issued_no_draft_fields_check CHECK (status <> \'ISSUED\' OR (draft_form_data IS NULL AND number_override IS NULL AND sequence_number_override IS NULL))');
            DB::statement('ALTER TABLE letters ADD CONSTRAINT letters_sequence_override_check CHECK (sequence_number_override BETWEEN 1 AND 999999)');
            DB::statement("CREATE INDEX letters_active_drafts_idx ON letters (created_by_user_id, updated_at DESC, id DESC) WHERE status = 'DRAFT' AND deleted_at IS NULL");
            DB::statement('CREATE INDEX letters_full_number_idx ON letters (full_number)');
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('letters');
    }
};

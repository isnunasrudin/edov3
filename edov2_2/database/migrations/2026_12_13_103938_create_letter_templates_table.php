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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `letter_templates`):
     * template admin dimiliki aplikasi, template privat dimiliki satu akun.
     * Nama dinormalisasi agar unik per lingkup yang belum diarsipkan.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('letter_templates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('owner_user_id')->nullable();
            $table->foreignUlid('index_code_id');
            $table->text('scope');
            $table->text('name');
            $table->text('normalized_name');
            $table->jsonb('document');
            $table->timestampTz('archived_at', 6)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });

        Schema::table('letter_templates', function (Blueprint $table) {
            $table->foreign('owner_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('index_code_id')->references('id')->on('letter_index_codes')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE letter_templates ADD CONSTRAINT letter_templates_scope_check CHECK (scope IN ('ADMIN', 'PRIVATE'))");
            DB::statement('ALTER TABLE letter_templates ADD CONSTRAINT letter_templates_owner_check CHECK ((scope = \'ADMIN\' AND owner_user_id IS NULL) OR (scope = \'PRIVATE\' AND owner_user_id IS NOT NULL))');
            DB::statement('CREATE UNIQUE INDEX letter_templates_admin_name_unique ON letter_templates (normalized_name) WHERE scope = \'ADMIN\' AND archived_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX letter_templates_private_name_unique ON letter_templates (owner_user_id, normalized_name) WHERE scope = \'PRIVATE\' AND archived_at IS NULL');
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('letter_templates');
    }
};

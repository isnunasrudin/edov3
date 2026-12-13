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
     * `training_checklist_items`): daftar berkas administrasi bawaan per jenis
     * pengkaderan. `session_key` diturunkan aplikasi dari nama item untuk
     * mencocokkan unggahan pada `training_attachments`.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('training_checklist_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('training_type_id');
            $table->text('attachment_type');
            $table->text('item_name');
            $table->boolean('is_required')->default(true);
            $table->integer('sort_order');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });

        Schema::table('training_checklist_items', function (Blueprint $table) {
            $table->foreign('training_type_id')->references('id')->on('training_types')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE training_checklist_items ADD CONSTRAINT training_checklist_items_type_check CHECK (attachment_type IN ('tor', 'lpj', 'photo', 'other'))");
            DB::statement('ALTER TABLE training_checklist_items ADD CONSTRAINT training_checklist_items_sort_check CHECK (sort_order > 0)');
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_checklist_items');
    }
};

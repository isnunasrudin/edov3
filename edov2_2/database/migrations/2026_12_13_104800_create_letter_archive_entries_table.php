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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `letter_archive_entries`):
     * kepemilikan arsip many-to-many antara surat dan pimpinan, satu entri per
     * arah per pimpinan.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('letter_archive_entries', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('letter_id');
            $table->foreignUlid('organizational_unit_id');
            $table->text('direction');
            $table->date('sent_or_received_date')->nullable();
            $table->text('status');
            $table->text('local_reference_number')->nullable();
            $table->text('notes')->nullable();
            $table->timestampTz('archived_at', 6)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique(['letter_id', 'organizational_unit_id', 'direction']);
        });

        Schema::table('letter_archive_entries', function (Blueprint $table) {
            $table->foreign('letter_id')->references('id')->on('letters')->restrictOnDelete();
            $table->foreign('organizational_unit_id')->references('id')->on('organizational_units')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE letter_archive_entries ADD CONSTRAINT letter_archive_entries_direction_check CHECK (direction IN ('INCOMING', 'OUTGOING'))");
            DB::statement('CREATE INDEX letter_archive_entries_inbox_idx ON letter_archive_entries (organizational_unit_id, direction, sent_or_received_date DESC, id DESC) WHERE archived_at IS NULL');
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('letter_archive_entries');
    }
};

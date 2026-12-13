<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi.
     *
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `training_organizers`):
     * unit organisasi penyelenggara event, banyak-ke-banyak.
     */
    public function up(): void
    {
        Schema::create('training_organizers', function (Blueprint $table) {
            $table->foreignUlid('training_event_id');
            $table->foreignUlid('organizational_unit_id');
            $table->timestampTz('created_at', 6)->useCurrent();

            $table->primary(['training_event_id', 'organizational_unit_id']);
        });

        Schema::table('training_organizers', function (Blueprint $table) {
            $table->foreign('training_event_id')->references('id')->on('training_events')->restrictOnDelete();
            $table->foreign('organizational_unit_id')->references('id')->on('organizational_units')->restrictOnDelete();
        });
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_organizers');
    }
};

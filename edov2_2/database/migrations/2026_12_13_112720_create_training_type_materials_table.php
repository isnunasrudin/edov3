<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi.
     *
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel
     * `training_type_materials`): materi mana yang berlaku untuk jenis
     * pengkaderan tertentu.
     */
    public function up(): void
    {
        Schema::create('training_type_materials', function (Blueprint $table) {
            $table->foreignUlid('training_type_id');
            $table->foreignUlid('training_material_id');
            $table->timestampTz('created_at', 6)->useCurrent();

            $table->primary(['training_type_id', 'training_material_id']);
        });

        Schema::table('training_type_materials', function (Blueprint $table) {
            $table->foreign('training_type_id')->references('id')->on('training_types')->restrictOnDelete();
            $table->foreign('training_material_id')->references('id')->on('training_materials')->restrictOnDelete();
        });
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_type_materials');
    }
};

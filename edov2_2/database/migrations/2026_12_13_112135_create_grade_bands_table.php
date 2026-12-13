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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `grade_bands`):
     * rentang predikat bawaan per jenis pengkaderan.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('grade_bands', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('training_type_id');
            $table->decimal('minimum_score', 8, 3);
            $table->decimal('maximum_score', 8, 3);
            $table->text('name');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });

        Schema::table('grade_bands', function (Blueprint $table) {
            $table->foreign('training_type_id')->references('id')->on('training_types')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement('ALTER TABLE grade_bands ADD CONSTRAINT grade_bands_range_check CHECK (minimum_score <= maximum_score)');
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('grade_bands');
    }
};

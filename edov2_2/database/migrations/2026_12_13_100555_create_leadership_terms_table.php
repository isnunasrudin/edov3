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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `leadership_terms`):
     * rentang periode tidak boleh tumpang tindih per unit, dan hanya satu periode aktif per unit.
     */
    public function up(): void
    {
        Schema::create('leadership_terms', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organizational_unit_id');
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('term_number')->nullable();
            $table->boolean('is_active')->default(false);
            $table->text('approval_letter_number')->nullable();
            $table->foreignUlid('approval_letter_file_id')->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique(['organizational_unit_id', 'term_number']);
        });

        Schema::table('leadership_terms', function (Blueprint $table) {
            $table->foreign('organizational_unit_id')->references('id')->on('organizational_units')->restrictOnDelete();
            $table->foreign('approval_letter_file_id')->references('id')->on('files')->restrictOnDelete();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE leadership_terms ADD CONSTRAINT leadership_terms_date_order CHECK (end_date >= start_date)');
            DB::statement('ALTER TABLE leadership_terms ADD CONSTRAINT leadership_terms_term_number_range CHECK (term_number BETWEEN 1 AND 3999)');
            DB::statement('CREATE UNIQUE INDEX leadership_terms_one_active ON leadership_terms (organizational_unit_id) WHERE is_active');
            DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
            DB::statement("ALTER TABLE leadership_terms ADD CONSTRAINT leadership_terms_no_overlap EXCLUDE USING gist ((organizational_unit_id::text COLLATE \"C\") WITH =, daterange(start_date, end_date, '[]') WITH &&)");
        }
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('leadership_terms');
    }
};

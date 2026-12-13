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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `letter_index_codes`):
     * katalog kode indeks IPNU, IPPNU, dan Surat Bersama. Scope `JOINT`
     * selalu berpasangan dengan kategori `JOINT`.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('letter_index_codes', function (Blueprint $table) use ($isPostgres) {
            $table->ulid('id')->primary();
            $isPostgres
                ? $table->text('code')->collation('C')
                : $table->text('code');
            $table->text('category');
            $table->text('scope');
            $table->text('name');
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique(['scope', 'code']);
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE letter_index_codes ADD CONSTRAINT letter_index_codes_scope_check CHECK (scope IN ('IPNU', 'IPPNU', 'JOINT'))");
            DB::statement("ALTER TABLE letter_index_codes ADD CONSTRAINT letter_index_codes_category_check CHECK (category IN ('GENERAL', 'SPECIAL', 'JOINT'))");
            DB::statement("ALTER TABLE letter_index_codes ADD CONSTRAINT letter_index_codes_joint_pair CHECK ((scope = 'JOINT') = (category = 'JOINT'))");
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('letter_index_codes');
    }
};

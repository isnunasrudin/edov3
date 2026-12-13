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
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `organizations`):
     * `code` adalah kunci bisnis teks (IPNU/IPPNU), bukan ULID. Collation `C`
     * hanya berlaku di PostgreSQL; SQLite tidak mengenal collation itu.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('organizations', function (Blueprint $table) use ($isPostgres) {
            $isPostgres
                ? $table->text('code')->collation('C')
                : $table->text('code');
            $table->text('name');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            // Primary key dikompilasi sebagai ALTER terpisah; tidak ada FK di migrasi
            // ini yang merujuk tabel ini, jadi urutannya aman.
            $table->primary('code');
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `organizations`):
     * `code` adalah kunci bisnis teks (IPNU/IPPNU), bukan ULID.
     */
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->text('code')->collation('C');
            $table->text('name');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            // Primary key dikompilasi sebagai ALTER terpisah; tabel ini tidak
            // dirujuk FK pada migrasi yang sama sehingga urutannya aman.
            $table->primary('code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};

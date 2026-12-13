<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `member_contacts`):
     * satu baris per kanal per anggota, nilai ternormalisasi unik antar anggota.
     */
    public function up(): void
    {
        Schema::create('member_contacts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('member_id');
            $table->text('channel');
            $table->text('normalized_value');
            $table->timestampTz('verified_at', 6)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique(['member_id', 'channel']);
            $table->unique(['channel', 'normalized_value']);
        });

        Schema::table('member_contacts', function (Blueprint $table) {
            $table->foreign('member_id')->references('id')->on('members')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_contacts');
    }
};

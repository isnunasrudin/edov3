<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi.
     *
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `organizational_unit_users`
     * ): penugasan peran langsung pada satu unit, dengan PK komposit.
     */
    public function up(): void
    {
        Schema::create('organizational_unit_users', function (Blueprint $table) {
            $table->foreignId('user_id');
            $table->foreignUlid('organizational_unit_id');
            $table->foreignUlid('role_id');
            $table->timestampTz('created_at', 6)->useCurrent();

            $table->primary(['user_id', 'organizational_unit_id', 'role_id']);
            $table->index(['organizational_unit_id', 'user_id'], 'organizational_unit_users_unit_lookup_idx');
        });

        Schema::table('organizational_unit_users', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('organizational_unit_id')->references('id')->on('organizational_units')->restrictOnDelete();
            $table->foreign('role_id')->references('id')->on('roles')->restrictOnDelete();
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('organizational_unit_users');
    }
};

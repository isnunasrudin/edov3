<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `members`). Profil anggota
     * terpisah dari akun: `user_id` opsional dan unik bila terisi.
     */
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->restrictOnDelete();
            $table->foreignUlid('address_id')->nullable();
            $table->foreignUlid('photo_file_id')->nullable();
            $table->text('name');
            $table->text('national_id_ciphertext')->nullable();
            $table->text('national_id_lookup_hash')->nullable();
            $table->text('gender');
            $table->text('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->integer('joined_year')->nullable();
            $table->text('neighborhood_unit_code')->nullable();
            $table->text('community_unit_code')->nullable();
            $table->text('hamlet')->nullable();
            $table->text('hobbies')->nullable();
            $table->text('marital_status')->nullable();
            $table->text('occupation')->nullable();
            $table->timestampTz('archived_at', 6)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });

        Schema::table('members', function (Blueprint $table) {
            $table->foreign('address_id')->references('id')->on('addresses')->restrictOnDelete();
            $table->foreign('photo_file_id')->references('id')->on('files')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};

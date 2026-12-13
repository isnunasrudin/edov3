<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat pendidikan anggota (soft delete).
     */
    public function up(): void
    {
        Schema::create('member_education_records', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('member_id');
            $table->text('level');
            $table->text('institution_name');
            $table->text('field_of_study')->nullable();
            $table->integer('start_year')->nullable();
            $table->integer('end_year')->nullable();
            $table->text('status')->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
            $table->timestampTz('deleted_at', 6)->nullable();
        });

        Schema::table('member_education_records', function (Blueprint $table) {
            $table->foreign('member_id')->references('id')->on('members')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_education_records');
    }
};

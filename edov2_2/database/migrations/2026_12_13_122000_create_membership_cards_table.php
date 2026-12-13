<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kartu anggota versi per NIA. Snapshot data disimpan agar kartu lama
     * tidak berubah ketika profil diperbarui.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('membership_cards', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('member_number_id');
            $table->integer('version');
            $table->text('status');
            $table->text('verification_code')->unique();
            $table->jsonb('display_snapshot');
            $table->foreignUlid('file_id')->nullable();
            $table->timestampTz('issued_at', 6)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
            $table->unique(['member_number_id', 'version']);
        });

        Schema::table('membership_cards', function (Blueprint $table) {
            $table->foreign('member_number_id')->references('id')->on('member_numbers')->restrictOnDelete();
            $table->foreign('file_id')->references('id')->on('files')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE membership_cards ADD CONSTRAINT membership_cards_status_check CHECK (status IN ('DRAFT', 'ISSUED', 'REVOKED'))");
            DB::statement('ALTER TABLE membership_cards ADD CONSTRAINT membership_cards_version_check CHECK (version >= 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_cards');
    }
};

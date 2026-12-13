<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `files`).
     */
    public function up(): void
    {
        Schema::create('files', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('uploader_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('disk');
            $table->text('storage_key');
            $table->text('original_name');
            $table->text('mime');
            $table->bigInteger('size_bytes');
            $table->text('checksum');
            $table->text('visibility');
            $table->timestampTz('created_at', 6)->useCurrent();

            $table->unique(['disk', 'storage_key']);
        });

        // Constraint negatif tidak bisa dibuat lewat Blueprint; batasi ke Postgres
        // karena test berjalan di SQLite.
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE files ADD CONSTRAINT files_size_bytes_check CHECK (size_bytes >= 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};

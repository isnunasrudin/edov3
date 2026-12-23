<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan hierarki jabatan dan batas tingkat pimpinan.
     */
    public function up(): void
    {
        Schema::table('position_types', function (Blueprint $table): void {
            $table->foreignUlid('parent_id')->nullable();
            $table->jsonb('allowed_levels')->nullable();
        });

        Schema::table('position_types', function (Blueprint $table): void {
            $table->foreign('parent_id')->references('id')->on('position_types')->restrictOnDelete();
            $table->index('parent_id');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE position_types ADD CONSTRAINT position_types_parent_not_self CHECK (parent_id <> id)');
        }
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE position_types DROP CONSTRAINT IF EXISTS position_types_parent_not_self');
            Schema::table('position_types', function (Blueprint $table): void {
                $table->dropForeign(['parent_id']);
            });
        }

        Schema::table('position_types', function (Blueprint $table): void {
            $table->dropIndex(['parent_id']);
            $table->dropColumn(['parent_id', 'allowed_levels']);
        });
    }
};

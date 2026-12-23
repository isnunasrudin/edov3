<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan penanda materi wajib dan materi tambahan.
     *
     * Materi wajib mengikuti jenis pengkaderan; materi tambahan dapat
     * ditambahkan manual pada masing-masing event.
     */
    public function up(): void
    {
        Schema::table('training_materials', function (Blueprint $table): void {
            $table->boolean('is_required')->default(false);
        });

        Schema::table('training_material_assignments', function (Blueprint $table): void {
            $table->boolean('is_required')->default(false);
        });

        $requiredIds = DB::table('training_materials')
            ->whereIn('code', ['MAT-01', 'MAT-02', 'MAT-03'])
            ->pluck('id');

        if ($requiredIds->isNotEmpty()) {
            DB::table('training_materials')
                ->whereIn('id', $requiredIds)
                ->update(['is_required' => true]);
            DB::table('training_material_assignments')
                ->whereIn('training_material_id', $requiredIds)
                ->update(['is_required' => true]);
        }
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::table('training_material_assignments', function (Blueprint $table): void {
            $table->dropColumn('is_required');
        });

        Schema::table('training_materials', function (Blueprint $table): void {
            $table->dropColumn('is_required');
        });
    }
};

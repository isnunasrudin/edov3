<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Tambahkan identitas akun ULID tanpa mengubah PK bigint Laravel.
     *
     * Menurut `DATABASE-DESIGN.md`: kolom diisi untuk akun yang sudah ada
     * sebelum constraint NOT NULL diterapkan.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->ulid('ulid')->nullable()->after('id');
        });

        DB::table('users')
            ->whereNull('ulid')
            ->pluck('id')
            ->each(fn (int $id) => DB::table('users')
                ->where('id', $id)
                ->update(['ulid' => (string) Str::ulid()]));

        Schema::table('users', function (Blueprint $table) {
            $table->ulid('ulid')->nullable(false)->change();
            $table->unique('ulid');
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['ulid']);
            $table->dropColumn('ulid');
        });
    }
};

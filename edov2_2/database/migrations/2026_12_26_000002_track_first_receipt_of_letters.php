<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letter_archive_entries', function (Blueprint $table): void {
            $table->timestampTz('first_received_at')->nullable();
        });

        DB::table('letter_archive_entries')->where('direction', 'INCOMING')->where('status', '!=', 'PENDING')
            ->update(['first_received_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('letter_archive_entries', function (Blueprint $table): void {
            $table->dropColumn('first_received_at');
        });
    }
};

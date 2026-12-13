<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('membership_card_batches', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->text('code')->unique();
            $table->text('status');
            $table->timestampTz('printed_at', 6)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE membership_card_batches ADD CONSTRAINT membership_card_batches_status_check CHECK (status IN ('DRAFT', 'PRINTED'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_card_batches');
    }
};

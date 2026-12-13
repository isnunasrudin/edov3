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

        Schema::create('membership_card_payments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('membership_card_request_id');
            $table->bigInteger('amount_idr');
            $table->text('status');
            $table->foreignUlid('receipt_file_id')->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });

        Schema::table('membership_card_payments', function (Blueprint $table) {
            $table->foreign('membership_card_request_id')->references('id')->on('membership_card_requests')->restrictOnDelete();
            $table->foreign('receipt_file_id')->references('id')->on('files')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement('ALTER TABLE membership_card_payments ADD CONSTRAINT membership_card_payments_amount_check CHECK (amount_idr >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_card_payments');
    }
};

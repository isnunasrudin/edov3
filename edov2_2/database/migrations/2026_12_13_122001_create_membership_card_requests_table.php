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

        Schema::create('membership_card_requests', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('member_id');
            $table->foreignUlid('membership_card_id')->nullable();
            $table->text('status');
            $table->timestampTz('submitted_at', 6);
            $table->timestampTz('processed_at', 6)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });

        Schema::table('membership_card_requests', function (Blueprint $table) {
            $table->foreign('member_id')->references('id')->on('members')->restrictOnDelete();
            $table->foreign('membership_card_id')->references('id')->on('membership_cards')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE membership_card_requests ADD CONSTRAINT membership_card_requests_status_check CHECK (status IN ('SUBMITTED', 'APPROVED', 'REJECTED'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_card_requests');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_providers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->text('code')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });

        Schema::create('sync_batches', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('provider_id');
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->text('direction');
            $table->text('status');
            $table->timestampTz('started_at', 6)->nullable();
            $table->timestampTz('finished_at', 6)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });

        Schema::table('sync_batches', function (Blueprint $table) {
            $table->foreign('provider_id')->references('id')->on('sync_providers')->restrictOnDelete();
            $table->foreign('actor_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::create('sync_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('batch_id');
            $table->text('entity_type');
            $table->text('external_id');
            $table->text('status');
            $table->text('idempotency_key')->unique();
            $table->foreignUlid('member_id')->nullable();
            $table->foreignUlid('training_event_id')->nullable();
            $table->jsonb('selected_data');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });

        Schema::table('sync_items', function (Blueprint $table) {
            $table->foreign('batch_id')->references('id')->on('sync_batches')->restrictOnDelete();
            $table->foreign('member_id')->references('id')->on('members')->restrictOnDelete();
            $table->foreign('training_event_id')->references('id')->on('training_events')->restrictOnDelete();
        });

        Schema::create('sync_attempts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('item_id');
            $table->integer('attempt_number');
            $table->text('status');
            $table->text('error_code')->nullable();
            $table->timestampTz('attempted_at', 6);
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->unique(['item_id', 'attempt_number']);
        });

        Schema::table('sync_attempts', function (Blueprint $table) {
            $table->foreign('item_id')->references('id')->on('sync_items')->restrictOnDelete();
        });

        Schema::create('external_member_identities', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('provider_id');
            $table->foreignUlid('member_id');
            $table->text('external_id');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
            $table->unique(['provider_id', 'external_id']);
        });

        Schema::table('external_member_identities', function (Blueprint $table) {
            $table->foreign('provider_id')->references('id')->on('sync_providers')->restrictOnDelete();
            $table->foreign('member_id')->references('id')->on('members')->restrictOnDelete();
        });

        Schema::create('external_training_identities', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('provider_id');
            $table->foreignUlid('training_event_id');
            $table->text('external_id');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
            $table->unique(['provider_id', 'external_id']);
        });

        Schema::table('external_training_identities', function (Blueprint $table) {
            $table->foreign('provider_id')->references('id')->on('sync_providers')->restrictOnDelete();
            $table->foreign('training_event_id')->references('id')->on('training_events')->restrictOnDelete();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE sync_items ADD CONSTRAINT sync_items_entity_check CHECK (entity_type IN ('MEMBER', 'TRAINING_EVENT'))");
            DB::statement('ALTER TABLE sync_items ADD CONSTRAINT sync_items_target_check CHECK (member_id IS NULL OR training_event_id IS NULL)');
            DB::statement('ALTER TABLE sync_attempts ADD CONSTRAINT sync_attempts_number_check CHECK (attempt_number >= 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('external_training_identities');
        Schema::dropIfExists('external_member_identities');
        Schema::dropIfExists('sync_attempts');
        Schema::dropIfExists('sync_items');
        Schema::dropIfExists('sync_batches');
        Schema::dropIfExists('sync_providers');
    }
};

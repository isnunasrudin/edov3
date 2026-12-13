<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_card_batch_items', function (Blueprint $table) {
            $table->foreignUlid('batch_id');
            $table->foreignUlid('membership_card_id');
            $table->integer('slot');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->primary(['batch_id', 'membership_card_id']);
            $table->unique(['batch_id', 'slot']);
        });

        Schema::table('membership_card_batch_items', function (Blueprint $table) {
            $table->foreign('batch_id')->references('id')->on('membership_card_batches')->restrictOnDelete();
            $table->foreign('membership_card_id')->references('id')->on('membership_cards')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_card_batch_items');
    }
};

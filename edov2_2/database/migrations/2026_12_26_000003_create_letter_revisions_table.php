<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_revisions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('letter_id')->constrained('letters')->restrictOnDelete();
            $table->foreignId('edited_by_user_id')->constrained('users')->restrictOnDelete();
            $table->json('before');
            $table->json('after');
            $table->timestampTz('created_at');
            $table->index(['letter_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_revisions');
    }
};

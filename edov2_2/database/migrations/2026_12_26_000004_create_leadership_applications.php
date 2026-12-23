<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leadership_application_checklists', function (Blueprint $table): void {
            $table->string('kind', 20);
            $table->string('level', 3);
            $table->string('banom', 5);
            $table->json('items');
            $table->primary(['kind', 'level', 'banom']);
        });

        Schema::create('leadership_applications', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('leadership_term_id')->constrained()->restrictOnDelete();
            $table->foreignUlid('applicant_id')->constrained('organizational_units')->restrictOnDelete();
            $table->foreignUlid('authority_id')->constrained('organizational_units')->restrictOnDelete();
            $table->string('kind', 20);
            $table->string('status', 20);
            $table->date('term_start');
            $table->date('term_end');
            $table->json('checklist')->nullable();
            $table->foreignUlid('request_letter_id')->nullable()->unique()->constrained('letters')->restrictOnDelete();
            $table->foreignUlid('result_letter_id')->nullable()->unique()->constrained('letters')->restrictOnDelete();
            $table->timestampsTz();
            $table->index(['leadership_term_id', 'kind', 'status']);
        });

        Schema::create('leadership_application_events', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('leadership_application_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 20);
            $table->text('note')->nullable();
            $table->json('attachments')->nullable();
            $table->timestampsTz();
            $table->index(['leadership_application_id', 'id'], 'leadership_application_events_history_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leadership_application_events');
        Schema::dropIfExists('leadership_applications');
        Schema::dropIfExists('leadership_application_checklists');
    }
};

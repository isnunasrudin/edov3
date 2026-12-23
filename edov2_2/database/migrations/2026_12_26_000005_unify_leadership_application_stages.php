<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leadership_applications', function (Blueprint $table): void {
            $table->ulid('recommendation_request_letter_id')->nullable()->index();
            $table->ulid('recommendation_result_letter_id')->nullable()->index();
        });

        Schema::table('leadership_application_events', function (Blueprint $table): void {
            $table->string('stage', 20)->nullable();
        });

        DB::table('leadership_applications')->orderBy('id')->chunkById(100, function ($applications): void {
            foreach ($applications as $application) {
                DB::table('leadership_application_events')
                    ->where('leadership_application_id', $application->id)
                    ->update(['stage' => $application->kind]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('leadership_application_events', function (Blueprint $table): void {
            $table->dropColumn('stage');
        });

        Schema::table('leadership_applications', function (Blueprint $table): void {
            $table->dropColumn(['recommendation_request_letter_id', 'recommendation_result_letter_id']);
        });
    }
};

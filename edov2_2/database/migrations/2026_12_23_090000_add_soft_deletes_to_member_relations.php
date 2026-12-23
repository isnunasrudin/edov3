<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gunakan soft delete pada relasi anggota dan bebaskan kontak aktif.
     */
    public function up(): void
    {
        foreach (['member_contacts', 'memberships', 'training_enrollments', 'membership_card_requests'] as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->timestampTz('deleted_at', 6)->nullable();
            });
        }

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE member_contacts DROP CONSTRAINT IF EXISTS member_contacts_channel_normalized_value_unique');
        } else {
            DB::statement('DROP INDEX IF EXISTS member_contacts_channel_normalized_value_unique');
        }

        DB::statement('CREATE UNIQUE INDEX member_contacts_active_unique ON member_contacts (channel, normalized_value) WHERE deleted_at IS NULL');
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS member_contacts_active_unique');

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE member_contacts ADD CONSTRAINT member_contacts_channel_normalized_value_unique UNIQUE (channel, normalized_value)');
        } else {
            DB::statement('CREATE UNIQUE INDEX member_contacts_channel_normalized_value_unique ON member_contacts (channel, normalized_value)');
        }

        foreach (['member_contacts', 'memberships', 'training_enrollments', 'membership_card_requests'] as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropColumn('deleted_at');
            });
        }
    }
};

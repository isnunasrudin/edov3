<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi.
     *
     * Definisi mengikuti `DATABASE-SCHEMA.sql` (tabel `training_staff`):
     * instruktur/pelatih dan satu penanggung jawab per event.
     */
    public function up(): void
    {
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::create('training_staff', function (Blueprint $table) {
            $table->foreignUlid('training_event_id');
            $table->foreignUlid('member_id');
            $table->text('role');
            $table->timestampTz('created_at', 6)->useCurrent();

            $table->primary(['training_event_id', 'member_id', 'role']);
        });

        Schema::table('training_staff', function (Blueprint $table) {
            $table->foreign('training_event_id')->references('id')->on('training_events')->restrictOnDelete();
            $table->foreign('member_id')->references('id')->on('members')->restrictOnDelete();
        });

        if ($isPostgres) {
            DB::statement("ALTER TABLE training_staff ADD CONSTRAINT training_staff_role_check CHECK (role IN ('TRAINER', 'RESPONSIBLE'))");
            DB::statement("CREATE UNIQUE INDEX training_staff_one_responsible ON training_staff (training_event_id) WHERE role = 'RESPONSIBLE'");
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_staff');
    }
};

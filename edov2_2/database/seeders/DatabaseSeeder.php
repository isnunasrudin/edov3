<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserIdentity;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Isi database aplikasi.
     *
     * Tidak memakai `WithoutModelEvents`: hook `creating` pada model User
     * menghasilkan ULID akun, jadi event model harus tetap aktif.
     */
    public function run(): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => bcrypt('password')],
        );

        // Akun demo butuh identitas untuk login: kredensial dibaca dari
        // `user_identities`, bukan langsung dari kolom email.
        UserIdentity::query()->firstOrCreate(
            ['provider' => 'email', 'subject' => 'test@example.com'],
            ['user_id' => $user->getKey()],
        );

        // Urutannya mengikuti FK: organisasi dan wilayah sebelum unit, unit
        // sebelum jenis jabatan yang merujuk organisasi, anggota setelah
        // wilayah, lalu periode kepengurusan dan keanggotaan di atasnya.
        $this->call([
            OrganizationSeeder::class,
            AddressSeeder::class,
            OrganizationalUnitSeeder::class,
            PositionTypeSeeder::class,
            RoleSeeder::class,
            MemberSeeder::class,
            LeadershipTermSeeder::class,
            MembershipSeeder::class,
            MemberNumberSeeder::class,
            OrganizationalUnitUserSeeder::class,
            // Kaderisasi butuh jenis pengkaderan, unit, dan anggota lebih dulu.
            TrainingTypeSeeder::class,
            TrainingChecklistItemSeeder::class,
            TrainingEventSeeder::class,
            TrainingOrganizerSeeder::class,
            TrainingEnrollmentSeeder::class,
            // Materi dan nilai butuh event serta pendaftaran di atas.
            TrainingMaterialSeeder::class,
            TrainingTypeMaterialSeeder::class,
            AssessmentSchemaSeeder::class,
            TrainingMaterialAssignmentSeeder::class,
            MaterialScoreSeeder::class,
            LetterIndexCodeSeeder::class,
            LetterNumberingRuleSeeder::class,
            LetterTemplateSeeder::class,
            CertificateNumberingRuleSeeder::class,
            SyncProviderSeeder::class,
        ]);
    }
}

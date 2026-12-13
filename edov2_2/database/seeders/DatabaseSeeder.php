<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserIdentity;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Tidak memakai `WithoutModelEvents`: hook `creating` pada model User
     * menghasilkan ULID akun, sehingga event model harus tetap aktif.
     */
    public function run(): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => bcrypt('password')],
        );

        // Akun demo butuh identitas agar bisa login: kredensial dibaca dari
        // `user_identities`, bukan langsung dari kolom email.
        UserIdentity::query()->firstOrCreate(
            ['provider' => 'email', 'subject' => 'test@example.com'],
            ['user_id' => $user->getKey()],
        );

        // Urutan mengikuti FK: organisasi dan wilayah sebelum unit, unit sebelum
        // jenis jabatan yang merujuk organisasi, anggota setelah wilayah.
        $this->call([
            OrganizationSeeder::class,
            AddressSeeder::class,
            OrganizationalUnitSeeder::class,
            PositionTypeSeeder::class,
            MemberSeeder::class,
        ]);
    }
}

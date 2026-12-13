<?php

namespace Database\Seeders;

use App\Models\User;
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
        User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => bcrypt('password')],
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

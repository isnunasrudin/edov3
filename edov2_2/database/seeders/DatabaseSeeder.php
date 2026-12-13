<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => bcrypt('password')],
        );

        // Urutan mengikuti FK: organisasi dan wilayah sebelum unit, unit sebelum
        // jenis jabatan yang merujuk organisasi.
        $this->call([
            OrganizationSeeder::class,
            AddressSeeder::class,
            OrganizationalUnitSeeder::class,
            PositionTypeSeeder::class,
        ]);
    }
}

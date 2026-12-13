<?php

namespace Database\Seeders;

use App\Models\Organization;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    /**
     * Banom yang dikenal aplikasi. `code` adalah kunci bisnis, bukan ULID.
     *
     * @var array<string, string>
     */
    private const ORGANIZATIONS = [
        'IPNU' => 'Ikatan Pelajar Nahdlatul Ulama',
        'IPPNU' => 'Ikatan Pelajar Putri Nahdlatul Ulama',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::ORGANIZATIONS as $code => $name) {
            Organization::query()->updateOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}

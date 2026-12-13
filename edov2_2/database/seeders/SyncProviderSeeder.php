<?php

namespace Database\Seeders;

use App\Models\SyncProvider;
use Illuminate\Database\Seeder;

class SyncProviderSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['SISTA' => 'Sistem Informasi Anggota IPNU & IPPNU', 'Sirekan' => 'Sistem rekap keanggotaan Nahdlatul Ulama'] as $code => $name) {
            SyncProvider::query()->updateOrCreate(['code' => $code], ['is_active' => true]);
        }
    }
}

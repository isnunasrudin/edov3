<?php

namespace Database\Seeders;

use App\Models\Address;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AddressSeeder extends Seeder
{
    /**
     * Impor wilayah prototipe dari `resources/data/alamat.json`.
     *
     * Fixture memakai id `addr-*` yang tidak kompatibel dengan ULID, sehingga
     * setiap baris memperoleh ULID baru dan `code` dipakai sebagai kunci alami
     * agar seeder dapat dijalankan ulang tanpa menduplikasi.
     */
    public function run(): void
    {
        /** @var list<array{id: string, parentId: ?string, kode: string, tingkat: string, nama: string}> $rows */
        $rows = File::json(resource_path('data/alamat.json'), JSON_THROW_ON_ERROR);

        // ULID yang sudah ada dipakai ulang per `code`, supaya seeder dapat
        // dijalankan berulang tanpa memutus relasi induk.
        $existingIds = Address::query()->pluck('id', 'code');

        $ids = [];
        foreach ($rows as $row) {
            $ids[$row['id']] = $existingIds[$row['kode']] ?? (string) Str::ulid();
        }

        $timestamp = now();
        $payload = [];

        foreach ($rows as $row) {
            $parentId = $row['parentId'];

            $payload[] = [
                'id' => $ids[$row['id']],
                'parent_id' => $parentId === null ? null : $ids[$parentId],
                'code' => $row['kode'],
                'name' => $row['nama'],
                'level' => $row['tingkat'],
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }

        Address::upsert($payload, ['code'], ['parent_id', 'name', 'level', 'updated_at']);
    }
}

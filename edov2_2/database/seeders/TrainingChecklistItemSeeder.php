<?php

namespace Database\Seeders;

use App\Models\TrainingChecklistItem;
use App\Models\TrainingType;
use Illuminate\Database\Seeder;

class TrainingChecklistItemSeeder extends Seeder
{
    /**
     * Checklist administrasi bawaan untuk setiap jenis pengkaderan.
     *
     * Kolom: [jenis berkas, nama item].
     *
     * @var list<array{0: string, 1: string}>
     */
    private const ITEMS = [
        [TrainingChecklistItem::TYPE_TOR, 'TOR Kegiatan'],
        [TrainingChecklistItem::TYPE_LPJ, 'LPJ Kegiatan'],
        [TrainingChecklistItem::TYPE_PHOTO, 'Foto Pembukaan'],
        [TrainingChecklistItem::TYPE_PHOTO, 'Foto Penutupan'],
        [TrainingChecklistItem::TYPE_PHOTO, 'Foto Baiat'],
    ];

    /**
     * Jalankan seeder database.
     */
    public function run(): void
    {
        $types = TrainingType::query()->get(['id']);

        foreach ($types as $type) {
            foreach (self::ITEMS as $index => [$attachmentType, $itemName]) {
                TrainingChecklistItem::query()->updateOrCreate(
                    [
                        'training_type_id' => $type->getKey(),
                        'attachment_type' => $attachmentType,
                        'item_name' => $itemName,
                    ],
                    [
                        'is_required' => true,
                        'sort_order' => $index + 1,
                    ],
                );
            }
        }
    }
}

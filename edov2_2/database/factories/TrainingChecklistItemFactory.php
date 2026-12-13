<?php

namespace Database\Factories;

use App\Models\TrainingChecklistItem;
use App\Models\TrainingType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingChecklistItem>
 */
class TrainingChecklistItemFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'training_type_id' => TrainingType::factory(),
            'attachment_type' => TrainingChecklistItem::TYPE_TOR,
            'item_name' => 'TOR Kegiatan',
            'is_required' => true,
            'sort_order' => 1,
        ];
    }
}

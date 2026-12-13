<?php

namespace Database\Factories;

use App\Models\StoredFile;
use App\Models\TrainingAttachment;
use App\Models\TrainingEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingAttachment>
 */
class TrainingAttachmentFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'training_event_id' => TrainingEvent::factory(),
            'file_id' => StoredFile::factory(),
            'attachment_type' => 'tor',
            'session_key' => '',
        ];
    }
}

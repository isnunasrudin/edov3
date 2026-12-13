<?php

namespace Database\Factories;

use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoredFile>
 */
class StoredFileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uploader_user_id' => User::factory(),
            'disk' => 'local',
            'storage_key' => 'files/'.fake()->uuid().'.pdf',
            'original_name' => fake()->word().'.pdf',
            'mime' => 'application/pdf',
            'size_bytes' => fake()->numberBetween(12_000, 4_000_000),
            'checksum' => hash('sha256', fake()->uuid()),
            'visibility' => 'private',
        ];
    }
}

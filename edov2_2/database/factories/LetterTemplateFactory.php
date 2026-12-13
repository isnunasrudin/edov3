<?php

namespace Database\Factories;

use App\Models\LetterIndexCode;
use App\Models\LetterTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LetterTemplate>
 */
class LetterTemplateFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Template '.fake()->unique()->words(3, true);

        return [
            'owner_user_id' => null,
            'index_code_id' => LetterIndexCode::factory(),
            'scope' => 'ADMIN',
            'name' => $name,
            'normalized_name' => LetterTemplate::normalizeName($name),
            'document' => [
                'title' => $name,
                'pages' => [['id' => 'page-1', 'html' => '<p>Isi template</p>']],
                'settings' => ['size' => 'A4', 'orientation' => 'portrait'],
            ],
            'archived_at' => null,
        ];
    }

    /**
     * Template privat milik satu akun.
     */
    public function private(User $owner): static
    {
        return $this->state(fn (array $attributes): array => [
            'scope' => 'PRIVATE',
            'owner_user_id' => $owner->getKey(),
        ]);
    }

    /**
     * Template yang memakai kode indeks tertentu.
     */
    public function forIndexCode(LetterIndexCode $indexCode): static
    {
        return $this->state(fn (array $attributes): array => [
            'index_code_id' => $indexCode->getKey(),
        ]);
    }
}

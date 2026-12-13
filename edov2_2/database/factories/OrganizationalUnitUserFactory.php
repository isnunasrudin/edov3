<?php

namespace Database\Factories;

use App\Models\OrganizationalUnit;
use App\Models\OrganizationalUnitUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizationalUnitUser>
 */
class OrganizationalUnitUserFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'organizational_unit_id' => OrganizationalUnit::factory(),
            'role_id' => Role::factory(),
            'created_at' => now(),
        ];
    }
}

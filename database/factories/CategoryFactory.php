<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'roles' => [Role::Siswa->value, Role::Ortu->value, Role::Guru->value],
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    /**
     * @param  list<Role>  $roles
     */
    public function forRoles(array $roles): static
    {
        return $this->state(fn (array $attributes): array => [
            'roles' => array_map(fn (Role $role): string => $role->value, $roles),
        ]);
    }
}

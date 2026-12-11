<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ActivationStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => Role::Siswa->usernamePrefix().fake()->unique()->numerify('##########'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'class_name' => null,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'activation_status' => ActivationStatus::Aktif,
            'activated_at' => now(),
            'activated_by' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }

    public function belumAktif(): static
    {
        return $this->state(fn (array $attributes): array => [
            'activation_status' => ActivationStatus::BelumAktif,
            'activated_at' => null,
        ]);
    }

    public function menungguAktivasi(): static
    {
        return $this->state(fn (array $attributes): array => [
            'activation_status' => ActivationStatus::MenungguAktivasi,
            'activated_at' => null,
        ]);
    }

    public function withRole(Role $role): static
    {
        return $this
            ->state(fn (array $attributes): array => [
                'username' => match ($role) {
                    Role::Siswa, Role::Ortu => $role->usernamePrefix().fake()->unique()->numerify('##########'),
                    Role::Guru => fake()->unique()->numerify('##################'),
                    Role::Pj => 'pj_'.fake()->unique()->numerify('####'),
                    Role::Ks => 'ks_'.fake()->unique()->numerify('####'),
                },
            ])
            ->afterCreating(function (User $user) use ($role): void {
                SpatieRole::findOrCreate($role->value, 'web');
                $user->assignRole($role->value);
            });
    }

    public function siswa(): static
    {
        return $this->withRole(Role::Siswa);
    }

    public function ortu(): static
    {
        return $this->withRole(Role::Ortu);
    }

    public function guru(): static
    {
        return $this->withRole(Role::Guru);
    }

    public function pj(): static
    {
        return $this->withRole(Role::Pj);
    }

    public function ks(): static
    {
        return $this->withRole(Role::Ks);
    }
}

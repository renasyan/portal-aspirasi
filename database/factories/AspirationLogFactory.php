<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AspirationStatus;
use App\Models\Aspiration;
use App\Models\AspirationLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AspirationLog>
 */
class AspirationLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'aspiration_id' => Aspiration::factory(),
            'from_status' => null,
            'to_status' => AspirationStatus::Pending,
            'actor_id' => User::factory()->siswa(),
            'note' => 'Aspirasi diterima oleh sistem.',
            'created_at' => now(),
        ];
    }
}

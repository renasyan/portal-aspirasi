<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Priority;
use App\Models\SlaPolicy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SlaPolicy>
 */
class SlaPolicyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'priority' => Priority::Sedang,
            'days' => Priority::Sedang->defaultSlaDays(),
        ];
    }
}

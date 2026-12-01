<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\KpiTarget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiTarget>
 */
class KpiTargetFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kpi_code' => 'KPI-'.fake()->unique()->numerify('##'),
            'target_value' => 85.00,
            'unit' => 'persen',
        ];
    }
}

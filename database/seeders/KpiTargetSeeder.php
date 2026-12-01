<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\KpiTarget;
use Illuminate\Database\Seeder;

class KpiTargetSeeder extends Seeder
{
    /**
     * Default dashboard KPI targets per DECISIONS D-07 (PRD v2.3 13 KPIs).
     *
     * @return list<array{kpi_code: string, target_value: ?float, unit: string}>
     */
    public static function definitions(): array
    {
        return [
            ['kpi_code' => 'KPI-01', 'target_value' => null, 'unit' => 'tiket'],
            ['kpi_code' => 'KPI-02', 'target_value' => null, 'unit' => 'tiket'],
            ['kpi_code' => 'KPI-03', 'target_value' => null, 'unit' => 'persen'],
            ['kpi_code' => 'KPI-04', 'target_value' => null, 'unit' => 'tiket'],
            ['kpi_code' => 'KPI-05', 'target_value' => null, 'unit' => 'persen'],
            ['kpi_code' => 'KPI-06', 'target_value' => null, 'unit' => 'tiket'],
            ['kpi_code' => 'KPI-07', 'target_value' => 3.00, 'unit' => 'hari_kerja'],
            ['kpi_code' => 'KPI-08', 'target_value' => null, 'unit' => 'persen'],
            ['kpi_code' => 'KPI-09', 'target_value' => null, 'unit' => 'tiket'],
            ['kpi_code' => 'KPI-10', 'target_value' => null, 'unit' => 'persen'],
            ['kpi_code' => 'KPI-11', 'target_value' => 85.00, 'unit' => 'persen'],
            ['kpi_code' => 'KPI-12', 'target_value' => null, 'unit' => 'persen'],
            ['kpi_code' => 'KPI-13', 'target_value' => 95.00, 'unit' => 'persen'],
        ];
    }

    public function run(): void
    {
        foreach (self::definitions() as $definition) {
            KpiTarget::query()->updateOrCreate(
                ['kpi_code' => $definition['kpi_code']],
                [
                    'target_value' => $definition['target_value'],
                    'unit' => $definition['unit'],
                ]
            );
        }
    }
}

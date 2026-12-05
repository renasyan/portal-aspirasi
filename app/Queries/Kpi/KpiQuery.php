<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use App\Models\Aspiration;
use App\Models\KpiTarget;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Shared helpers for the KPI query classes (app/Queries/Kpi/Kpi01… Kpi13…).
 */
abstract class KpiQuery
{
    protected function target(string $kpiCode): ?float
    {
        return KpiTarget::query()->where('kpi_code', $kpiCode)->first()?->target_value;
    }

    protected function percent(int $part, int $whole): float
    {
        return $whole === 0 ? 0.0 : round($part / $whole * 100, 1);
    }

    /**
     * Read a timestamp column as wall-clock values without timezone conversion.
     * Grouping happens in PHP so the same code works on SQLite, MySQL, and PostgreSQL.
     *
     * @param  Builder<Aspiration>  $query
     * @return Collection<int, CarbonImmutable>
     */
    protected function wallClockTimes(Builder $query, string $column = 'created_at'): Collection
    {
        return $query->toBase()
            ->pluck($column)
            ->filter()
            ->map(fn (mixed $value): CarbonImmutable => CarbonImmutable::parse(
                substr((string) $value, 0, 19),
                (string) config('aspirasi.timezone', 'Asia/Jakarta'),
            ))
            ->values();
    }
}

<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use App\Models\Aspiration;
use App\Models\Holiday;
use App\Models\KpiTarget;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Shared helpers for the KPI query classes (app/Queries/Kpi/Kpi01… Kpi13…).
 */
abstract class KpiQuery
{
    /** @var array<string, bool>|null */
    private ?array $holidays = null;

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

    /**
     * Count moments per time bucket over the whole filter period, empty buckets included.
     *
     * @param  Collection<int, CarbonImmutable>  $moments
     * @return list<array{key: string, start: CarbonImmutable, count: int}>
     */
    protected function bucketCounts(Collection $moments, KpiFilter $filter): array
    {
        $granularity = $filter->granularity();
        $counts = $moments->countBy(fn (CarbonImmutable $moment): string => $granularity->keyFor($moment))->all();

        $points = [];
        for ($cursor = $granularity->startOf($filter->from); $cursor->lessThanOrEqualTo($filter->to); $cursor = $granularity->next($cursor)) {
            $key = $granularity->keyFor($cursor);
            $points[] = ['key' => $key, 'start' => $cursor, 'count' => (int) ($counts[$key] ?? 0)];
        }

        return $points;
    }

    /**
     * Same result as App\Support\WorkingDays::workingDaysBetween(), but loads the holiday
     * table once per query object instead of once per aspiration (no N+1 on the dashboard).
     */
    protected function workingDaysBetween(CarbonInterface $start, CarbonInterface $end): int
    {
        $timezone = (string) config('aspirasi.timezone', 'Asia/Jakarta');
        $from = CarbonImmutable::instance($start)->setTimezone($timezone)->startOfDay();
        $to = CarbonImmutable::instance($end)->setTimezone($timezone)->startOfDay();

        if ($from->equalTo($to)) {
            return 0;
        }

        $sign = $from->lessThan($to) ? 1 : -1;
        [$low, $high] = $sign === 1 ? [$from, $to] : [$to, $from];

        $weekdays = array_map('intval', (array) config('aspirasi.sla.working_days', [1, 2, 3, 4, 5]));
        $holidays = $this->holidays ??= Holiday::query()
            ->pluck('date')
            ->mapWithKeys(fn (mixed $date): array => [CarbonImmutable::parse($date)->toDateString() => true])
            ->all();

        $count = 0;
        for ($cursor = $low->addDay(); $cursor->lessThanOrEqualTo($high); $cursor = $cursor->addDay()) {
            if (in_array($cursor->dayOfWeekIso, $weekdays, true) && ! isset($holidays[$cursor->toDateString()])) {
                $count++;
            }
        }

        return $count * $sign;
    }
}

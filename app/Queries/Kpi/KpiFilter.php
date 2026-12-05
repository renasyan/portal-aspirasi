<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\Sentiment;
use App\Models\Aspiration;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * Filter shared by every KPI query: period (by submission time) and category,
 * plus the optional sentiment, priority, and status filters shown on the dashboard.
 *
 * Dates are compared as wall-clock values in the school's timezone (config aspirasi.timezone).
 */
final readonly class KpiFilter
{
    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
        public ?int $categoryId = null,
        public ?Sentiment $sentiment = null,
        public ?Priority $priority = null,
        public ?AspirationStatus $status = null,
    ) {
        if ($to->lessThan($from)) {
            throw new InvalidArgumentException('KPI filter end date must not be before its start date.');
        }
    }

    /**
     * Whole days from the start of $from to the end of $to, in the school's timezone.
     */
    public static function between(
        CarbonInterface|string $from,
        CarbonInterface|string $to,
        ?int $categoryId = null,
        ?Sentiment $sentiment = null,
        ?Priority $priority = null,
        ?AspirationStatus $status = null,
    ): self {
        return new self(
            self::toSchoolTime($from)->startOfDay(),
            self::toSchoolTime($to)->endOfDay(),
            $categoryId,
            $sentiment,
            $priority,
            $status,
        );
    }

    public function withCategory(?int $categoryId): self
    {
        return new self($this->from, $this->to, $categoryId, $this->sentiment, $this->priority, $this->status);
    }

    /**
     * @return Builder<Aspiration>
     */
    public function query(): Builder
    {
        return $this->apply(Aspiration::query());
    }

    /**
     * @param  Builder<Aspiration>  $query
     * @return Builder<Aspiration>
     */
    public function apply(Builder $query): Builder
    {
        $table = $query->getModel()->getTable();

        return $query
            ->whereBetween("{$table}.created_at", [$this->from, $this->to])
            ->when($this->categoryId !== null, fn (Builder $q) => $q->where("{$table}.category_id", $this->categoryId))
            ->when($this->status !== null, fn (Builder $q) => $q->where("{$table}.status", $this->status->value))
            ->when($this->sentiment !== null, fn (Builder $q) => $q->where(
                // Effective label: PJ correction wins over the model's label (Aspiration::effectiveSentiment()).
                fn (Builder $inner) => $inner
                    ->where("{$table}.sentiment_corrected", $this->sentiment->value)
                    ->orWhere(fn (Builder $raw) => $raw
                        ->whereNull("{$table}.sentiment_corrected")
                        ->where("{$table}.sentiment", $this->sentiment->value))
            ))
            ->when($this->priority !== null, fn (Builder $q) => $q->where(
                // Effective priority: final priority from PJ, else the suggestion (Aspiration::effectivePriority()).
                fn (Builder $inner) => $inner
                    ->where("{$table}.priority", $this->priority->value)
                    ->orWhere(fn (Builder $raw) => $raw
                        ->whereNull("{$table}.priority")
                        ->where("{$table}.priority_suggested", $this->priority->value))
            ));
    }

    public function granularity(): TrendGranularity
    {
        return TrendGranularity::forPeriod($this->from, $this->to);
    }

    /**
     * Number of calendar months touched by the period (Jul 1 – Dec 31 = 6).
     */
    public function monthSpan(): int
    {
        return ($this->to->year * 12 + $this->to->month) - ($this->from->year * 12 + $this->from->month) + 1;
    }

    private static function toSchoolTime(CarbonInterface|string $value): CarbonImmutable
    {
        $timezone = (string) config('aspirasi.timezone', 'Asia/Jakarta');

        if ($value instanceof CarbonInterface) {
            return CarbonImmutable::parse($value->format('Y-m-d H:i:s'), $timezone);
        }

        return CarbonImmutable::parse($value, $timezone);
    }
}

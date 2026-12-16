<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\Sentiment;
use App\Models\Category;
use App\Queries\Kpi\KpiFilter;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Query-string filter of the KPI dashboard (and its exports in T-19).
 *
 * Period precedence: custom range (from + to) → month → semester → quick preset → current academic year.
 * Presets never extend past today; the academic year runs from 1 July to 30 June.
 */
class KpiFilterRequest extends FormRequest
{
    public const PRESETS = ['today', 'week', 'month', 'academic_year'];

    public function authorize(): bool
    {
        return true; // Access is limited to PJ & KS by the admin route middleware.
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'period' => ['nullable', Rule::in(self::PRESETS)],
            'month' => ['nullable', 'date_format:Y-m'],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
            'from' => ['nullable', 'date_format:Y-m-d', 'required_with:to'],
            'to' => ['nullable', 'date_format:Y-m-d', 'required_with:from', 'after_or_equal:from'],
            'category' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'sentiment' => ['nullable', Rule::enum(Sentiment::class)],
            'priority' => ['nullable', Rule::enum(Priority::class)],
            'status' => ['nullable', Rule::enum(AspirationStatus::class)],
        ];
    }

    public function kpiFilter(): KpiFilter
    {
        [$from, $to] = $this->periodRange();

        return KpiFilter::between(
            $from,
            $to,
            $this->filled('category') ? (int) $this->validated('category') : null,
            $this->filled('sentiment') ? Sentiment::from((string) $this->validated('sentiment')) : null,
            $this->filled('priority') ? Priority::from((string) $this->validated('priority')) : null,
            $this->filled('status') ? AspirationStatus::from((string) $this->validated('status')) : null,
        );
    }

    /**
     * Which period control is active: a preset key, "month", "semester", or "custom".
     */
    public function activePeriod(): string
    {
        return match (true) {
            $this->filled('from') && $this->filled('to') => 'custom',
            $this->filled('month') => 'month_select',
            $this->filled('semester') => 'semester',
            $this->filled('period') => (string) $this->validated('period'),
            default => 'academic_year',
        };
    }

    public function periodLabel(): string
    {
        $years = $this->academicYearLabel();

        return match ($this->activePeriod()) {
            'academic_year' => __('kpi.period.academic_year_label', ['years' => $years]),
            'semester' => __('kpi.period.semester_'.$this->validated('semester'), ['years' => $years]),
            'today' => __('kpi.period.today'),
            'week' => __('kpi.period.week'),
            'month' => __('kpi.period.month'),
            default => __('kpi.period.custom'),
        };
    }

    /**
     * Human-readable list of the non-period filters, e.g. ["Kategori: Fasilitas dan Infrastruktur"].
     *
     * @return list<string>
     */
    public function activeFilterLabels(): array
    {
        $labels = [];

        if ($this->filled('category')) {
            $labels[] = __('kpi.filter.category').': '.Category::query()->whereKey($this->validated('category'))->value('name');
        }
        if ($this->filled('sentiment')) {
            $labels[] = __('kpi.filter.sentiment').': '.__('kpi.sentiment.'.$this->validated('sentiment'));
        }
        if ($this->filled('priority')) {
            $labels[] = __('kpi.filter.priority').': '.__('kpi.priority.'.$this->validated('priority'));
        }
        if ($this->filled('status')) {
            $labels[] = __('kpi.filter.status').': '.AspirationStatus::from((string) $this->validated('status'))->label();
        }

        return $labels;
    }

    /**
     * Period label with its dates, e.g. "Tahun ajaran 2026/2027 (1 Jul 2026 – 31 Des 2026)".
     */
    public function periodRangeLabel(KpiFilter $filter): string
    {
        $date = fn (CarbonImmutable $d): string => $d->day.' '.__('kpi.months_short')[$d->month].' '.$d->year;

        return $this->periodLabel().' ('.$date($filter->from).' – '.$date($filter->to).')';
    }

    /**
     * Months of the current academic year up to the current month, newest first.
     *
     * @return list<array{value: string, label: string}>
     */
    public function monthOptions(): array
    {
        $options = [];
        for ($cursor = $this->today()->startOfMonth(); $cursor->greaterThanOrEqualTo($this->academicYearStart()); $cursor = $cursor->subMonthNoOverflow()) {
            $options[] = [
                'value' => $cursor->format('Y-m'),
                'label' => __('kpi.months_short')[$cursor->month].' '.$cursor->year,
            ];
        }

        return $options;
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function periodRange(): array
    {
        $today = $this->today();
        $yearStart = $this->academicYearStart();

        [$from, $to] = match ($this->activePeriod()) {
            'custom' => [
                CarbonImmutable::parse((string) $this->validated('from'), $this->timezone()),
                CarbonImmutable::parse((string) $this->validated('to'), $this->timezone()),
            ],
            'month_select' => (function (): array {
                $month = CarbonImmutable::createFromFormat('Y-m-d', $this->validated('month').'-01', $this->timezone());

                return [$month->startOfMonth(), $month->endOfMonth()];
            })(),
            'semester' => $this->validated('semester') === 'ganjil'
                ? [$yearStart, $yearStart->addMonths(5)->endOfMonth()]
                : [$yearStart->addMonths(6), $yearStart->addMonths(11)->endOfMonth()],
            'today' => [$today, $today],
            'week' => [$today->startOfWeek(CarbonImmutable::MONDAY), $today],
            'month' => [$today->startOfMonth(), $today],
            default => [$yearStart, $today],
        };

        // Presets and selections never reach into the future (except an explicit custom range).
        if ($this->activePeriod() !== 'custom' && $to->greaterThan($today)) {
            $to = $today;
        }
        if ($from->greaterThan($to)) {
            $from = $to;
        }

        return [$from, $to];
    }

    private function academicYearStart(): CarbonImmutable
    {
        $today = $this->today();
        $year = $today->month >= 7 ? $today->year : $today->year - 1;

        return CarbonImmutable::create($year, 7, 1, 0, 0, 0, $this->timezone());
    }

    private function academicYearLabel(): string
    {
        $start = $this->academicYearStart();

        return $start->year.'/'.($start->year + 1);
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone())->startOfDay();
    }

    private function timezone(): string
    {
        return (string) config('aspirasi.timezone', 'Asia/Jakarta');
    }
}

<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use App\Enums\AspirationStatus;
use Carbon\CarbonImmutable;

/**
 * Runs the 13 KPI queries for one filter and adds what the dashboard and the exports (T-19)
 * show around them: the summary sentence, chart-ready series, and short insights.
 */
final class KpiDashboard
{
    /**
     * @return array<string, mixed>
     */
    public function build(KpiFilter $filter): array
    {
        $kpi = [
            'kpi01' => (new Kpi01TotalAspirations)->get($filter),
            'kpi02' => (new Kpi02SubmissionTrend)->get($filter),
            'kpi03' => (new Kpi03ByCategory)->get($filter),
            'kpi04' => (new Kpi04SubmissionHeatmap)->get($filter),
            'kpi05' => (new Kpi05SentimentCount)->get($filter),
            'kpi06' => (new Kpi06NegativeTrend)->get($filter),
            'kpi07' => (new Kpi07AwaitingVerification)->get($filter),
            'kpi08' => (new Kpi08PriorityDistribution)->get($filter),
            'kpi09' => (new Kpi09Backlog)->get($filter),
            'kpi10' => (new Kpi10ResolutionRate)->get($filter),
            'kpi11' => (new Kpi11SlaAchievement)->get($filter),
            'kpi12' => (new Kpi12RejectionRate)->get($filter),
            'kpi13' => (new Kpi13ResolvedWithEvidence)->get($filter),
        ];

        return $kpi + [
            'filter' => $filter,
            'summary' => $this->summary($kpi['kpi10']),
            'insights' => $this->insights($kpi),
            'charts' => $this->charts($kpi),
        ];
    }

    /**
     * Chart.js-ready series (labels already in Indonesian).
     *
     * @param  array<string, array<string, mixed>>  $kpi
     * @return array<string, array<string, mixed>>
     */
    private function charts(array $kpi): array
    {
        $backlogStatuses = array_keys($kpi['kpi09']['by_status']);

        return [
            'kpi02' => [
                'labels' => self::trendLabels($kpi['kpi02']['points'], $kpi['kpi02']['granularity']),
                'counts' => array_column($kpi['kpi02']['points'], 'count'),
                'movingAverage' => array_column($kpi['kpi02']['points'], 'moving_average'),
                'countLabel' => __('kpi.card.unit_aspirations'),
                'averageLabel' => __('kpi.moving_average'),
            ],
            'kpi03' => [
                'ids' => array_column($kpi['kpi03']['items'], 'category_id'),
                'labels' => array_column($kpi['kpi03']['items'], 'name'),
                'counts' => array_column($kpi['kpi03']['items'], 'count'),
            ],
            'kpi05' => [
                'labels' => array_map(fn (array $i): string => __('kpi.sentiment.'.$i['sentiment']->value), $kpi['kpi05']['items']),
                'counts' => array_column($kpi['kpi05']['items'], 'count'),
            ],
            'kpi06' => [
                'labels' => self::trendLabels($kpi['kpi06']['points'], $kpi['kpi06']['granularity']),
                'counts' => array_column($kpi['kpi06']['points'], 'count'),
                'label' => __('kpi.sentiment.negatif'),
            ],
            'kpi08' => [
                'labels' => array_map(fn (array $i): string => __('kpi.priority.'.$i['priority']->value), $kpi['kpi08']['items']),
                'counts' => array_column($kpi['kpi08']['items'], 'count'),
            ],
            'kpi09' => [
                'labels' => array_column($kpi['kpi09']['by_category'], 'name'),
                'datasets' => array_map(fn (string $status): array => [
                    'key' => $status,
                    'label' => AspirationStatus::from($status)->label(),
                    'data' => array_map(fn (array $c): int => $c['by_status'][$status], $kpi['kpi09']['by_category']),
                ], $backlogStatuses),
            ],
            'kpi11' => [
                'rate' => $kpi['kpi11']['rate'],
                'target' => $kpi['kpi11']['target'],
                'labels' => array_column($kpi['kpi11']['by_category'], 'name'),
                'rates' => array_column($kpi['kpi11']['by_category'], 'rate'),
            ],
            'kpi12' => [
                'labels' => array_column($kpi['kpi12']['by_reason'], 'label'),
                'counts' => array_column($kpi['kpi12']['by_reason'], 'count'),
            ],
            'kpi13' => [
                'labels' => [__('kpi.kpi13_with'), __('kpi.kpi13_without')],
                'counts' => [$kpi['kpi13']['with_evidence'], $kpi['kpi13']['without_evidence']],
            ],
        ];
    }

    /**
     * One row per indicator with its headline value and target, shared by the PDF and CSV exports.
     *
     * @param  array<string, mixed>  $kpi  Result of build().
     * @return list<array{group: string, code: string, name: string, value: string, unit: string, target: string, status: string}>
     */
    public static function indicators(array $kpi): array
    {
        $n = fn (int|float|null $v, int $d = 0): string => self::number($v, $d);
        $status = fn (?bool $meets): string => match ($meets) {
            true => __('kpi.export.status_meets'),
            false => __('kpi.export.status_below'),
            null => __('kpi.export.status_monitor'),
        };
        $percentTarget = fn (?float $t): string => $t === null ? '—' : '≥ '.$n($t).'%';

        $unit = __('kpi.unit.'.$kpi['kpi02']['granularity']->value);
        $top = $kpi['kpi03']['items'][0] ?? null;
        $heatmap = $kpi['kpi04'];
        $negative = collect($kpi['kpi05']['items'])->firstWhere('sentiment.value', 'negatif');
        $high = $kpi['kpi08']['items'][0];
        $k07 = $kpi['kpi07'];

        return [
            ['group' => 'A', 'code' => 'KPI-01', 'name' => __('kpi.card.kpi01_title'), 'value' => $n($kpi['kpi01']['total']), 'unit' => __('kpi.card.unit_aspirations'), 'target' => '—', 'status' => $status(null)],
            ['group' => 'A', 'code' => 'KPI-02', 'name' => __('kpi.export.kpi02_name', ['unit' => $unit]), 'value' => $n($kpi['kpi02']['average'], 1), 'unit' => __('kpi.card.unit_aspirations'), 'target' => '—', 'status' => $status(null)],
            ['group' => 'A', 'code' => 'KPI-03', 'name' => __('kpi.export.kpi03_name'), 'value' => $top && $top['count'] ? $top['name'].' ('.$n($top['count']).'; '.$n($top['percent'], 1).'%)' : '—', 'unit' => '', 'target' => '—', 'status' => $status(null)],
            ['group' => 'A', 'code' => 'KPI-04', 'name' => __('kpi.export.kpi04_name'), 'value' => $heatmap['peak_day'] === null ? '—' : __('kpi.days_long')[$heatmap['peak_day']].', '.sprintf('%02d.00', $heatmap['peak_hour']), 'unit' => 'WIB', 'target' => '—', 'status' => $status(null)],
            ['group' => 'B', 'code' => 'KPI-05', 'name' => __('kpi.card.kpi05_title'), 'value' => $n($negative['percent'] ?? 0, 1), 'unit' => '%', 'target' => '—', 'status' => $status(null)],
            ['group' => 'B', 'code' => 'KPI-06', 'name' => __('kpi.export.kpi06_name'), 'value' => $kpi['kpi06']['change_percent'] === null ? '—' : $n($kpi['kpi06']['change_percent'], 1), 'unit' => '%', 'target' => '—', 'status' => $status(null)],
            ['group' => 'C', 'code' => 'KPI-07', 'name' => __('kpi.card.kpi07_title'), 'value' => $n($k07['pending']), 'unit' => __('kpi.card.unit_aspirations'), 'target' => '—', 'status' => $status(null)],
            ['group' => 'C', 'code' => 'KPI-07', 'name' => __('kpi.export.kpi07_response_name'), 'value' => $k07['average_first_response_days'] === null ? '—' : $n($k07['average_first_response_days'], 2), 'unit' => __('kpi.export.working_days'), 'target' => $k07['target'] === null ? '—' : '≤ '.$n($k07['target']).' '.__('kpi.export.working_days'), 'status' => $status($k07['meets_target'])],
            ['group' => 'C', 'code' => 'KPI-08', 'name' => __('kpi.export.kpi08_name'), 'value' => $n($high['percent'], 1), 'unit' => '%', 'target' => '—', 'status' => $status(null)],
            ['group' => 'C', 'code' => 'KPI-09', 'name' => __('kpi.card.kpi09_title'), 'value' => $n($kpi['kpi09']['total']).' ('.$n($kpi['kpi09']['overdue']).' '.__('kpi.export.overdue_lower').')', 'unit' => __('kpi.card.unit_aspirations'), 'target' => '—', 'status' => $status(null)],
            ['group' => 'D', 'code' => 'KPI-10', 'name' => __('kpi.kpi10_title'), 'value' => $n($kpi['kpi10']['rate'], 1), 'unit' => '%', 'target' => $percentTarget($kpi['kpi10']['target']), 'status' => $status(null)],
            ['group' => 'D', 'code' => 'KPI-11', 'name' => __('kpi.kpi11_title'), 'value' => $n($kpi['kpi11']['rate'], 1), 'unit' => '%', 'target' => $percentTarget($kpi['kpi11']['target']), 'status' => $status($kpi['kpi11']['meets_target'])],
            ['group' => 'D', 'code' => 'KPI-12', 'name' => __('kpi.kpi12_title'), 'value' => $n($kpi['kpi12']['rate'], 1), 'unit' => '%', 'target' => $percentTarget($kpi['kpi12']['target']), 'status' => $status(null)],
            ['group' => 'D', 'code' => 'KPI-13', 'name' => __('kpi.kpi13_title'), 'value' => $n($kpi['kpi13']['rate'], 1), 'unit' => '%', 'target' => $percentTarget($kpi['kpi13']['target']), 'status' => $status($kpi['kpi13']['meets_target'])],
        ];
    }

    /**
     * Indonesian number format: 1.234,5.
     */
    public static function number(int|float|null $value, int $decimals = 0): string
    {
        return number_format((float) ($value ?? 0), $decimals, ',', '.');
    }

    public static function trendLabel(CarbonImmutable $start, TrendGranularity $granularity, bool $withYear = false): string
    {
        $month = __('kpi.months_short')[$start->month];

        return match ($granularity) {
            TrendGranularity::Hour => $start->format('H').'.00',
            TrendGranularity::Day, TrendGranularity::Week => $start->day.' '.$month,
            TrendGranularity::Month => $withYear ? $month.' '.$start->format('y') : $month,
        };
    }

    /**
     * @param  list<array{start: CarbonImmutable}>  $points
     * @return list<string>
     */
    public static function trendLabels(array $points, TrendGranularity $granularity): array
    {
        $years = array_unique(array_map(fn (array $p): int => $p['start']->year, $points));
        $withYear = $granularity === TrendGranularity::Month && count($years) > 1 && count($points) > 12;

        return array_map(fn (array $p): string => self::trendLabel($p['start'], $granularity, $withYear), $points);
    }

    /**
     * @param  array<string, mixed>  $kpi10
     */
    private function summary(array $kpi10): string
    {
        if ($kpi10['total'] === 0) {
            return __('kpi.summary_empty');
        }

        $status = $kpi10['by_status'];

        return __('kpi.summary', [
            'total' => self::number($kpi10['total']),
            'resolved' => self::number($kpi10['resolved']),
            'rate' => self::number($kpi10['rate'], 1),
            'handling' => self::number($status[AspirationStatus::Approved->value] + $status[AspirationStatus::InProgress->value]),
            'pending' => self::number($status[AspirationStatus::Pending->value]),
            'rejected' => self::number($status[AspirationStatus::Rejected->value]),
        ]);
    }

    /**
     * @param  array<string, array<string, mixed>>  $kpi
     * @return array<string, string|null>
     */
    private function insights(array $kpi): array
    {
        $top = $kpi['kpi03']['items'][0] ?? null;
        $heatmap = $kpi['kpi04'];
        $trend = $kpi['kpi06'];
        $points = $trend['points'];

        $kpi06 = null;
        if ($trend['change_percent'] !== null && $points !== []) {
            $labels = self::trendLabels($points, $trend['granularity']);
            $replace = [
                'percent' => self::number(abs($trend['change_percent']), 1),
                'first' => $labels[0],
                'last' => $labels[array_key_last($labels)],
                'first_count' => $points[0]['count'],
                'last_count' => $points[array_key_last($points)]['count'],
            ];
            $kpi06 = match (true) {
                $trend['change_percent'] < 0 => __('kpi.kpi06_down', $replace),
                $trend['change_percent'] > 0 => __('kpi.kpi06_up', $replace),
                default => __('kpi.kpi06_flat', $replace),
            };
        }

        return [
            'kpi03' => $top === null || $top['count'] === 0 ? null : __('kpi.kpi03_insight', [
                'name' => $top['name'],
                'count' => self::number($top['count']),
                'percent' => self::number($top['percent'], 1),
            ]),
            'kpi04' => $heatmap['peak_day'] === null ? null : __('kpi.kpi04_insight', [
                'day' => __('kpi.days_long')[$heatmap['peak_day']],
                'hour' => sprintf('%02d.00', $heatmap['peak_hour']),
            ]),
            'kpi06' => $kpi06,
            'kpi12' => $kpi['kpi12']['top_reason'] === null ? null : __('kpi.kpi12_insight', [
                'reason' => $kpi['kpi12']['top_reason']->label(),
            ]),
        ];
    }
}

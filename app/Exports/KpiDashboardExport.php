<?php

declare(strict_types=1);

namespace App\Exports;

use App\Enums\AspirationStatus;
use App\Queries\Kpi\KpiDashboard;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * CSV export of the KPI dashboard for the active filter (T-19), in long format:
 * one row per value, so it can be filtered or pivoted in a spreadsheet.
 * Semicolon delimiter + decimal comma + BOM so Excel with Indonesian settings opens it cleanly.
 * Contains ticket codes but never the submitter's name or username (WV-14).
 */
final class KpiDashboardExport implements FromArray, WithCustomCsvSettings, WithHeadings
{
    /**
     * @param  array<string, mixed>  $kpi  Result of KpiDashboard::build().
     * @param  list<string>  $filters
     */
    public function __construct(
        private readonly array $kpi,
        private readonly string $period,
        private readonly array $filters,
        private readonly string $generatedAt,
    ) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_values(__('kpi.export.col'));
    }

    /**
     * @return array<string, mixed>
     */
    public function getCsvSettings(): array
    {
        return ['delimiter' => ';', 'use_bom' => true];
    }

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        $info = __('kpi.export.section_info');
        $summary = __('kpi.export.section_summary');

        $rows = [
            [$info, '', __('kpi.export.period'), $this->period, '', '', '', '', ''],
            [$info, '', __('kpi.export.filters'), $this->filters === [] ? __('kpi.export.no_filters') : implode(' · ', $this->filters), '', '', '', '', ''],
            [$info, '', __('kpi.export.generated'), $this->generatedAt, '', '', '', '', ''],
        ];

        foreach (KpiDashboard::indicators($this->kpi) as $indicator) {
            $rows[] = [$summary, $indicator['code'], $indicator['name'], '', '', '', $indicator['value'], $indicator['unit'], $indicator['target'], $indicator['status']];
        }

        return array_map(fn (array $row): array => array_slice(array_pad($row, 10, ''), 0, 10), [...$rows, ...$this->details()]);
    }

    /**
     * @return list<list<string>>
     */
    private function details(): array
    {
        $k = $this->kpi;
        $n = fn (int|float|null $v, int $d = 0): string => KpiDashboard::number($v, $d);
        $section = __('kpi.export.section_detail');
        $unit = __('kpi.card.unit_aspirations');
        $row = fn (string $code, string $indicator, string $detail, int|string $count, ?float $percent = null, string $rowUnit = '') => [
            $section, $code, $indicator, $detail, is_int($count) ? $n($count) : $count, $percent === null ? '' : $n($percent, 1), '', $rowUnit ?: ($percent === null ? '' : $unit),
        ];

        $rows = [];

        $labels = KpiDashboard::trendLabels($k['kpi02']['points'], $k['kpi02']['granularity']);
        foreach ($k['kpi02']['points'] as $i => $point) {
            $rows[] = $row('KPI-02', __('kpi.kpi02_title'), $point['start']->toDateString().' ('.$labels[$i].')', $point['count'], null, $unit);
        }
        foreach ($k['kpi03']['items'] as $item) {
            $rows[] = $row('KPI-03', __('kpi.kpi03_title'), $item['name'], $item['count'], $item['percent']);
        }
        foreach ($k['kpi04']['by_day'] as $day => $count) {
            $rows[] = $row('KPI-04', __('kpi.kpi04_title'), __('kpi.days_long')[$day], $count, null, $unit);
        }
        foreach ($k['kpi04']['by_hour'] as $hour => $count) {
            if ($count > 0) {
                $rows[] = $row('KPI-04', __('kpi.kpi04_title'), sprintf('%02d.00–%02d.59 WIB', $hour, $hour), $count, null, $unit);
            }
        }
        foreach ($k['kpi05']['items'] as $item) {
            $rows[] = $row('KPI-05', __('kpi.kpi05_title'), __('kpi.sentiment.'.$item['sentiment']->value), $item['count'], $item['percent']);
        }
        $rows[] = $row('KPI-05', __('kpi.kpi05_title'), __('kpi.export.unclassified'), $k['kpi05']['unclassified']['count'], $k['kpi05']['unclassified']['percent']);

        $negativeLabels = KpiDashboard::trendLabels($k['kpi06']['points'], $k['kpi06']['granularity']);
        foreach ($k['kpi06']['points'] as $i => $point) {
            $rows[] = $row('KPI-06', __('kpi.kpi06_title'), $point['start']->toDateString().' ('.$negativeLabels[$i].')', $point['count'], null, $unit);
        }

        $rows[] = $row('KPI-07', __('kpi.kpi07_title'), __('kpi.export.kpi07_forwarded'), $k['kpi07']['forwarded'], null, $unit);
        $rows[] = $row('KPI-07', __('kpi.kpi07_title'), __('kpi.export.kpi07_not_forwarded'), $k['kpi07']['not_forwarded'], null, $unit);
        $rows[] = $row('KPI-07', __('kpi.export.kpi07_waiting_name'), '', $k['kpi07']['average_waiting_days'] === null ? '—' : $n($k['kpi07']['average_waiting_days'], 2), null, __('kpi.export.working_days'));

        foreach ($k['kpi08']['items'] as $item) {
            $rows[] = $row('KPI-08', __('kpi.kpi08_title'), __('kpi.priority.'.$item['priority']->value), $item['count'], $item['percent']);
        }
        $rows[] = $row('KPI-08', __('kpi.kpi08_title'), __('kpi.export.unset'), $k['kpi08']['unset'], null, $unit);

        foreach ($k['kpi09']['by_status'] as $status => $count) {
            $rows[] = $row('KPI-09', __('kpi.card.kpi09_title'), AspirationStatus::from($status)->label(), $count, null, $unit);
        }
        foreach ($k['kpi09']['by_category'] as $category) {
            $rows[] = $row('KPI-09', __('kpi.kpi09_title'), $category['name'], $category['total'], null, $unit);
        }
        foreach ($k['kpi09']['oldest'] as $item) {
            $sla = match (true) {
                $item['is_overdue'] => __('kpi.sla_overdue'),
                $item['is_near_due'] => __('kpi.sla_near'),
                $item['sla_remaining_working_days'] !== null => __('kpi.sla_remaining', ['days' => $item['sla_remaining_working_days']]),
                default => __('kpi.sla_none'),
            };
            $rows[] = $row('KPI-09', __('kpi.kpi09_oldest_title'), implode(' · ', [
                $item['ticket_code'], $item['category'], $item['status']->label(), __('kpi.age_days', ['days' => $item['age_working_days']]), $sla,
            ]), $item['age_working_days'], null, __('kpi.export.working_days'));
        }

        foreach ($k['kpi10']['funnel'] as $stage) {
            $rows[] = $row('KPI-10', __('kpi.kpi10_title'), __('kpi.funnel.'.$stage['stage']), $stage['count'], $stage['percent']);
        }

        foreach ($k['kpi11']['by_category'] as $category) {
            $rows[] = $row('KPI-11', __('kpi.kpi11_title'), $category['name'].' ('.$n($category['on_time']).'/'.$n($category['resolved']).')', $category['on_time'], $category['rate']);
        }
        foreach ($k['kpi11']['items'] as $item) {
            if (! $item['on_time']) {
                $rows[] = $row('KPI-11', __('kpi.kpi11_table_title'), implode(' · ', [
                    $item['ticket_code'], $item['category'],
                    $item['sla_due_at'] === null ? __('kpi.sla_late_no_due') : __('kpi.sla_late', ['days' => $item['late_working_days']]),
                ]), $item['late_working_days'], null, __('kpi.export.working_days'));
            }
        }

        foreach ($k['kpi12']['by_reason'] as $reason) {
            $rows[] = $row('KPI-12', __('kpi.kpi12_title'), $reason['label'], $reason['count'], $reason['percent']);
        }

        $rows[] = $row('KPI-13', __('kpi.kpi13_title'), __('kpi.kpi13_with'), $k['kpi13']['with_evidence'], null, $unit);
        $rows[] = $row('KPI-13', __('kpi.kpi13_title'), __('kpi.kpi13_without'), $k['kpi13']['without_evidence'], null, $unit);

        return $rows;
    }
}

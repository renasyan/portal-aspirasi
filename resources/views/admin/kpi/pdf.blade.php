@php
    use App\Queries\Kpi\KpiDashboard;

    $n = fn (int|float|null $value, int $decimals = 0): string => KpiDashboard::number($value, $decimals);
    $k02 = $kpi['kpi02']; $k03 = $kpi['kpi03']; $k04 = $kpi['kpi04']; $k05 = $kpi['kpi05']; $k06 = $kpi['kpi06'];
    $k07 = $kpi['kpi07']; $k08 = $kpi['kpi08']; $k09 = $kpi['kpi09']; $k10 = $kpi['kpi10']; $k11 = $kpi['kpi11'];
    $k12 = $kpi['kpi12']; $k13 = $kpi['kpi13'];
    $trendLabels = KpiDashboard::trendLabels($k02['points'], $k02['granularity']);
    $negativeLabels = KpiDashboard::trendLabels($k06['points'], $k06['granularity']);
    $usedHours = array_keys(array_filter($k04['by_hour']));
    $hourFrom = min([7, ...$usedHours]);
    $hourTo = max([16, ...$usedHours]);
    $statusClass = fn (string $status): string => match ($status) {
        __('kpi.export.status_meets') => 'ok',
        __('kpi.export.status_below') => 'bad',
        default => 'muted',
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ __('kpi.export.pdf_title') }}</title>
    <style>
        @page { margin: 26px 30px 40px; }
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { font-size: 9.5px; color: #1f1f1f; }
        h1 { font-size: 17px; margin: 0 0 2px; }
        h2 { font-size: 11px; margin: 16px 0 6px; padding-bottom: 3px; border-bottom: 1.5px solid #f47c20; color: #1f1f1f; text-transform: uppercase; letter-spacing: 0.4px; }
        h3 { font-size: 10px; margin: 10px 0 4px; }
        h3 .code { color: #f47c20; }
        .school { color: #f47c20; font-weight: bold; font-size: 10px; }
        .muted { color: #8a8a8a; }
        .meta td { padding: 1px 8px 1px 0; vertical-align: top; }
        .summary { background: #fdeb9c; border: 1px solid #f6d36b; border-radius: 8px; padding: 9px 12px; margin-top: 10px; font-size: 11px; font-weight: bold; }
        .summary .label { color: #b45309; font-size: 8px; letter-spacing: 0.8px; display: block; margin-bottom: 2px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        table.data th { text-align: left; font-size: 8px; text-transform: uppercase; color: #8a8a8a; border-bottom: 1px solid #f1ebe3; padding: 4px 5px; }
        table.data td { border-bottom: 1px solid #f3eee8; padding: 4px 5px; vertical-align: middle; }
        table.data td.num, table.data th.num { text-align: right; white-space: nowrap; }
        .bar { background: #efe9e1; height: 7px; border-radius: 4px; width: 100%; }
        .bar span { display: block; height: 7px; border-radius: 4px; background: #f47c20; }
        .ok { color: #1f7a3d; font-weight: bold; }
        .bad { color: #b42323; font-weight: bold; }
        .two-col { width: 100%; border-collapse: collapse; }
        .two-col > tbody > tr > td { width: 50%; vertical-align: top; padding: 0 8px 0 0; }
        .two-col > tbody > tr > td + td { padding: 0 0 0 8px; }
        .heat td { width: 18px; height: 13px; text-align: center; font-size: 7.5px; border: 1px solid #fff; }
        .heat th { font-size: 7.5px; color: #8a8a8a; font-weight: normal; }
        .insight { background: #fff1e4; color: #b45309; padding: 5px 8px; border-radius: 6px; font-weight: bold; margin-top: 4px; }
        .footer { position: fixed; bottom: -26px; left: 0; right: 0; font-size: 8px; color: #8a8a8a; }
        .page-break { page-break-before: always; }
        .keep { page-break-inside: avoid; }
    </style>
</head>
<body>
    <div class="footer">{{ __('portal.school_name') }} · {{ __('kpi.export.pdf_title') }} · {{ __('kpi.export.privacy_note') }}</div>

    <div class="school">{{ __('portal.school_name') }} — {{ __('portal.school_tagline') }}</div>
    <h1>{{ __('kpi.export.pdf_title') }}</h1>
    <table class="meta">
        <tr><td class="muted">{{ __('kpi.export.period') }}</td><td><strong>{{ $period }}</strong></td></tr>
        <tr><td class="muted">{{ __('kpi.export.filters') }}</td><td>{{ $filters === [] ? __('kpi.export.no_filters') : implode(' · ', $filters) }}</td></tr>
        <tr><td class="muted">{{ __('kpi.export.generated') }}</td><td>{{ $generatedAt }} · {{ __('kpi.export.generated_by') }}: {{ $generatedBy }}</td></tr>
    </table>

    <div class="summary"><span class="label">{{ mb_strtoupper(__('kpi.summary_label')) }}</span>{{ $kpi['summary'] }}</div>

    <h2>{{ __('kpi.export.indicators') }}</h2>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 44px">{{ __('kpi.export.col.code') }}</th>
                <th>{{ __('kpi.export.col.indicator') }}</th>
                <th class="num">{{ __('kpi.export.col.value') }}</th>
                <th>{{ __('kpi.export.col.unit') }}</th>
                <th>{{ __('kpi.export.col.target') }}</th>
                <th>{{ __('kpi.export.col.status') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach (KpiDashboard::indicators($kpi) as $row)
                <tr>
                    <td><strong style="color: #f47c20">{{ $row['code'] }}</strong></td>
                    <td>{{ $row['name'] }}</td>
                    <td class="num"><strong>{{ $row['value'] }}</strong></td>
                    <td>{{ $row['unit'] }}</td>
                    <td>{{ $row['target'] }}</td>
                    <td class="{{ $statusClass($row['status']) }}">{{ $row['status'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- A. Aspirasi masuk --}}
    <h2>{{ __('kpi.group.a') }}</h2>
    <table class="two-col"><tr>
        <td>
            <h3><span class="code">KPI-02</span> {{ __('kpi.kpi02_title') }}</h3>
            <table class="data">
                <thead><tr><th>{{ __('kpi.unit.'.$k02['granularity']->value) }}</th><th class="num">{{ __('kpi.export.col.count') }}</th><th style="width: 45%"></th></tr></thead>
                <tbody>
                    @php $maxTrend = max([1, ...array_column($k02['points'], 'count')]); @endphp
                    @foreach ($k02['points'] as $i => $point)
                        <tr><td>{{ $trendLabels[$i] }}</td><td class="num">{{ $n($point['count']) }}</td><td><div class="bar"><span style="width: {{ round($point['count'] / $maxTrend * 100) }}%"></span></div></td></tr>
                    @endforeach
                </tbody>
            </table>
            <p class="muted">{{ __('kpi.kpi02_average', ['average' => $n($k02['average'], 1), 'unit' => __('kpi.unit.'.$k02['granularity']->value)]) }}</p>
        </td>
        <td>
            <h3><span class="code">KPI-03</span> {{ __('kpi.kpi03_title') }}</h3>
            <table class="data">
                <thead><tr><th>{{ __('kpi.col.category') }}</th><th class="num">{{ __('kpi.export.col.count') }}</th><th class="num">%</th></tr></thead>
                <tbody>
                    @foreach ($k03['items'] as $item)
                        <tr><td>{{ $item['name'] }}</td><td class="num">{{ $n($item['count']) }}</td><td class="num">{{ $n($item['percent'], 1) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            @if ($kpi['insights']['kpi03'])<div class="insight">{{ $kpi['insights']['kpi03'] }}</div>@endif
        </td>
    </tr></table>

    <div class="keep">
    <h3><span class="code">KPI-04</span> {{ __('kpi.kpi04_title') }}</h3>
    <table class="heat">
        <tr><th></th>@for ($h = $hourFrom; $h <= $hourTo; $h++)<th>{{ sprintf('%02d', $h) }}</th>@endfor<th>{{ __('kpi.export.col.count') }}</th></tr>
        @foreach ($k04['cells'] as $day => $hours)
            <tr>
                <th style="text-align: left">{{ __('kpi.days_short')[$day] }}</th>
                @for ($h = $hourFrom; $h <= $hourTo; $h++)
                    @php $v = $hours[$h]; $alpha = $k04['max'] ? round(0.12 + 0.88 * $v / $k04['max'], 2) : 0; @endphp
                    <td style="background: {{ $v ? "rgba(244,124,32,{$alpha})" : '#f6f3ef' }}; color: {{ $alpha > 0.55 ? '#fff' : '#7c3d0b' }}">{{ $v ?: '' }}</td>
                @endfor
                <th>{{ $n($k04['by_day'][$day]) }}</th>
            </tr>
        @endforeach
    </table>
    @if ($kpi['insights']['kpi04'])<div class="insight">{{ $kpi['insights']['kpi04'] }}</div>@endif
    </div>

    {{-- B. Sentimen --}}
    <h2>{{ __('kpi.group.b') }}</h2>
    <table class="two-col"><tr>
        <td>
            <h3><span class="code">KPI-05</span> {{ __('kpi.kpi05_title') }}</h3>
            <table class="data">
                <thead><tr><th>{{ __('kpi.filter.sentiment') }}</th><th class="num">{{ __('kpi.export.col.count') }}</th><th class="num">%</th></tr></thead>
                <tbody>
                    @foreach ($k05['items'] as $item)
                        <tr><td>{{ __('kpi.sentiment.'.$item['sentiment']->value) }}</td><td class="num">{{ $n($item['count']) }}</td><td class="num">{{ $n($item['percent'], 1) }}</td></tr>
                    @endforeach
                    <tr><td class="muted">{{ __('kpi.export.unclassified') }}</td><td class="num">{{ $n($k05['unclassified']['count']) }}</td><td class="num">{{ $n($k05['unclassified']['percent'], 1) }}</td></tr>
                </tbody>
            </table>
        </td>
        <td>
            <h3><span class="code">KPI-06</span> {{ __('kpi.kpi06_title') }}</h3>
            <table class="data">
                <thead><tr><th>{{ __('kpi.unit.'.$k06['granularity']->value) }}</th><th class="num">{{ __('kpi.sentiment.negatif') }}</th><th style="width: 45%"></th></tr></thead>
                <tbody>
                    @php $maxNeg = max([1, ...array_column($k06['points'], 'count')]); @endphp
                    @foreach ($k06['points'] as $i => $point)
                        <tr><td>{{ $negativeLabels[$i] }}</td><td class="num">{{ $n($point['count']) }}</td><td><div class="bar"><span style="width: {{ round($point['count'] / $maxNeg * 100) }}%; background: #e03a3a"></span></div></td></tr>
                    @endforeach
                </tbody>
            </table>
            @if ($kpi['insights']['kpi06'])<div class="insight">{{ $kpi['insights']['kpi06'] }}</div>@endif
        </td>
    </tr></table>

    {{-- C. Penanganan --}}
    <h2 class="page-break">{{ __('kpi.group.c') }}</h2>
    <table class="two-col"><tr>
        <td>
            <h3><span class="code">KPI-07</span> {{ __('kpi.kpi07_title') }}</h3>
            <table class="data">
                <tbody>
                    <tr><td>{{ __('kpi.kpi07_title') }}</td><td class="num"><strong>{{ $n($k07['pending']) }}</strong></td></tr>
                    <tr><td class="muted">— {{ __('kpi.export.kpi07_forwarded') }}</td><td class="num">{{ $n($k07['forwarded']) }}</td></tr>
                    <tr><td class="muted">— {{ __('kpi.export.kpi07_not_forwarded') }}</td><td class="num">{{ $n($k07['not_forwarded']) }}</td></tr>
                    <tr><td>{{ __('kpi.export.kpi07_waiting_name') }}</td><td class="num">{{ $k07['average_waiting_days'] === null ? '—' : $n($k07['average_waiting_days'], 2) }} {{ __('kpi.export.working_days') }}</td></tr>
                    <tr><td>{{ __('kpi.export.kpi07_response_name') }}</td><td class="num {{ $k07['meets_target'] === false ? 'bad' : ($k07['meets_target'] ? 'ok' : '') }}">{{ $k07['average_first_response_days'] === null ? '—' : $n($k07['average_first_response_days'], 2) }} {{ __('kpi.export.working_days') }}</td></tr>
                </tbody>
            </table>
        </td>
        <td>
            <h3><span class="code">KPI-08</span> {{ __('kpi.kpi08_title') }}</h3>
            <table class="data">
                <thead><tr><th>{{ __('kpi.filter.priority') }}</th><th class="num">{{ __('kpi.export.col.count') }}</th><th class="num">%</th></tr></thead>
                <tbody>
                    @foreach ($k08['items'] as $item)
                        <tr><td>{{ __('kpi.priority.'.$item['priority']->value) }}</td><td class="num">{{ $n($item['count']) }}</td><td class="num">{{ $n($item['percent'], 1) }}</td></tr>
                    @endforeach
                    <tr><td class="muted">{{ __('kpi.export.unset') }}</td><td class="num">{{ $n($k08['unset']) }}</td><td></td></tr>
                </tbody>
            </table>
        </td>
    </tr></table>

    <h3><span class="code">KPI-09</span> {{ __('kpi.kpi09_title') }}</h3>
    <table class="data">
        <thead>
            <tr>
                <th>{{ __('kpi.col.category') }}</th>
                @foreach (array_keys($k09['by_status']) as $status)<th class="num">{{ \App\Enums\AspirationStatus::from($status)->label() }}</th>@endforeach
                <th class="num">{{ __('kpi.export.col.count') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($k09['by_category'] as $category)
                <tr>
                    <td>{{ $category['name'] }}</td>
                    @foreach ($category['by_status'] as $count)<td class="num">{{ $n($count) }}</td>@endforeach
                    <td class="num"><strong>{{ $n($category['total']) }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">{{ __('kpi.kpi09_empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3><span class="code">KPI-09</span> {{ __('kpi.kpi09_oldest_title') }}</h3>
    <table class="data">
        <thead><tr><th>{{ __('kpi.col.ticket') }}</th><th>{{ __('kpi.col.category') }}</th><th>{{ __('kpi.col.status') }}</th><th>{{ __('kpi.col.priority') }}</th><th class="num">{{ __('kpi.col.age') }}</th><th>{{ __('kpi.col.sla') }}</th></tr></thead>
        <tbody>
            @forelse ($k09['oldest'] as $item)
                <tr>
                    <td><strong>{{ $item['ticket_code'] }}</strong></td>
                    <td>{{ $item['category'] }}</td>
                    <td>{{ $item['status']->label() }}</td>
                    <td>{{ $item['priority'] ? __('kpi.priority.'.$item['priority']->value) : __('kpi.priority.none') }}</td>
                    <td class="num">{{ __('kpi.age_days', ['days' => $item['age_working_days']]) }}</td>
                    <td>
                        @if ($item['is_overdue'])<span class="bad">{{ __('kpi.sla_overdue') }}</span>
                        @elseif ($item['is_near_due'])<span style="color: #b45309; font-weight: bold">{{ __('kpi.sla_near') }}</span>
                        @elseif ($item['sla_remaining_working_days'] !== null){{ __('kpi.sla_remaining', ['days' => $item['sla_remaining_working_days']]) }}
                        @else<span class="muted">{{ __('kpi.sla_none') }}</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">{{ __('kpi.kpi09_empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- D. Hasil penanganan --}}
    <h2>{{ __('kpi.group.d') }}</h2>
    <table class="two-col"><tr>
        <td>
            <h3><span class="code">KPI-10</span> {{ __('kpi.kpi10_title') }} — {{ $n($k10['rate'], 1) }}%</h3>
            <table class="data">
                <tbody>
                    @foreach ($k10['funnel'] as $stage)
                        <tr><td style="width: 32%">{{ __('kpi.funnel.'.$stage['stage']) }}</td><td><div class="bar"><span style="width: {{ $stage['percent'] }}%; background: {{ $stage['stage'] === 'selesai' ? '#2fa356' : '#f47c20' }}"></span></div></td><td class="num" style="width: 28%">{{ $n($stage['count']) }} · {{ $n($stage['percent'], 1) }}%</td></tr>
                    @endforeach
                </tbody>
            </table>

            <h3><span class="code">KPI-12</span> {{ __('kpi.kpi12_title') }} — {{ $n($k12['rate'], 1) }}%</h3>
            <p class="muted" style="margin: 0 0 3px">{{ __('kpi.kpi12_of', ['rejected' => $n($k12['rejected']), 'total' => $n($k12['total'])]) }}</p>
            <table class="data">
                <tbody>
                    @foreach ($k12['by_reason'] as $reason)
                        <tr><td>{{ $reason['label'] }}</td><td class="num">{{ $n($reason['count']) }}</td><td class="num">{{ $n($reason['percent'], 1) }}%</td></tr>
                    @endforeach
                </tbody>
            </table>

            <h3><span class="code">KPI-13</span> {{ __('kpi.kpi13_title') }} — <span class="{{ $k13['meets_target'] === false ? 'bad' : ($k13['meets_target'] ? 'ok' : '') }}">{{ $n($k13['rate'], 1) }}%</span></h3>
            <p style="margin: 0">{{ __('kpi.kpi13_of', ['with' => $n($k13['with_evidence']), 'resolved' => $n($k13['resolved'])]) }}@if ($k13['target'] !== null) · {{ __('kpi.target_line', ['target' => $n($k13['target'])]) }}@endif</p>
        </td>
        <td>
            <h3><span class="code">KPI-11</span> {{ __('kpi.kpi11_title') }} — <span class="{{ $k11['meets_target'] === false ? 'bad' : ($k11['meets_target'] ? 'ok' : '') }}">{{ $n($k11['rate'], 1) }}%</span></h3>
            <p class="muted" style="margin: 0 0 3px">{{ __('kpi.kpi11_on_time_of', ['on_time' => $n($k11['on_time']), 'resolved' => $n($k11['resolved'])]) }}@if ($k11['target'] !== null) · {{ __('kpi.target_line', ['target' => $n($k11['target'])]) }}@endif</p>
            <table class="data">
                <thead><tr><th>{{ __('kpi.col.category') }}</th><th class="num">{{ __('kpi.sla_on_time') }}</th><th class="num">%</th></tr></thead>
                <tbody>
                    @forelse ($k11['by_category'] as $category)
                        <tr><td>{{ $category['name'] }}</td><td class="num">{{ $n($category['on_time']) }}/{{ $n($category['resolved']) }}</td><td class="num {{ $category['meets_target'] === false ? 'bad' : ($category['meets_target'] ? 'ok' : '') }}">{{ $n($category['rate'], 1) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="muted">{{ __('kpi.kpi11_empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </td>
    </tr></table>

    <h3 class="page-break"><span class="code">KPI-11</span> {{ __('kpi.kpi11_table_title') }}</h3>
    <table class="data">
        <thead><tr><th>{{ __('kpi.col.ticket') }}</th><th>{{ __('kpi.col.category') }}</th><th>{{ __('kpi.col.priority') }}</th><th>{{ __('kpi.col.due') }}</th><th>{{ __('kpi.col.resolved') }}</th><th>{{ __('kpi.col.result') }}</th></tr></thead>
        <tbody>
            @forelse ($k11['items'] as $item)
                <tr>
                    <td><strong>{{ $item['ticket_code'] }}</strong></td>
                    <td>{{ $item['category'] }}</td>
                    <td>{{ $item['priority'] ? __('kpi.priority.'.$item['priority']->value) : __('kpi.priority.none') }}</td>
                    <td>{{ $item['sla_due_at']?->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ $item['resolved_at']->format('d/m/Y') }}</td>
                    <td>
                        @if ($item['on_time'])<span class="ok">{{ __('kpi.sla_on_time') }}</span>
                        @elseif ($item['sla_due_at'] === null)<span class="bad">{{ __('kpi.sla_late_no_due') }}</span>
                        @else<span class="bad">{{ __('kpi.sla_late', ['days' => $item['late_working_days']]) }}</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">{{ __('kpi.kpi11_empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

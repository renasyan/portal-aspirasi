<?php

declare(strict_types=1);

use App\Enums\AspirationStatus;
use App\Enums\Sentiment;
use App\Models\Category;
use App\Queries\Kpi\KpiDashboard;
use App\Queries\Kpi\KpiFilter;
use Carbon\CarbonImmutable;
use Database\Seeders\CategorySeeder;
use Database\Seeders\KpiTargetSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SlaPolicySeeder;
use Illuminate\Support\Facades\DB;
use Tests\Support\KpiDataset;

/*
 * Aturan yang harus selalu benar untuk data apa pun. Dijalankan pada beberapa set data acak
 * (seed berbeda), sehingga menguji logika perhitungan, bukan hanya angka tetap data demo.
 */

beforeEach(function (): void {
    $this->seed([RoleSeeder::class, CategorySeeder::class, SlaPolicySeeder::class, KpiTargetSeeder::class]);
    $this->travelTo(CarbonImmutable::parse('2027-01-10 10:00:00', 'Asia/Jakarta'));
});

/**
 * @param  array<string, mixed>  $items
 */
function kpiPercentSum(array $items): float
{
    return round(array_sum(array_column($items, 'percent')), 1);
}

it('menjaga semua invarian KPI pada data acak', function (int $seed): void {
    KpiDataset::make($seed);
    $filter = KpiFilter::between(KpiDataset::FROM, KpiDataset::TO);
    $k = (new KpiDashboard)->build($filter);

    $total = $k['kpi01']['total'];
    $byStatus = $k['kpi10']['by_status'];
    $appreciations = $filter->query()->where('is_appreciation', true)->count();

    expect($total)->toBeGreaterThan(0)
        ->and($appreciations)->toBeGreaterThan(0); // the dataset must exercise the appreciation path

    // Bagian-bagian selalu berjumlah sama dengan total.
    expect(array_sum(array_column($k['kpi03']['items'], 'count')))->toBe($total)            // per kategori
        ->and(array_sum(array_column($k['kpi05']['items'], 'count')) + $k['kpi05']['unclassified']['count'])->toBe($total) // sentimen
        ->and(array_sum($byStatus))->toBe($total)                                            // 5 status
        ->and($k['kpi08']['total'] + $k['kpi08']['unset'])->toBe($total)                     // prioritas
        ->and($k['kpi02']['total'])->toBe($total)                                            // tren
        ->and($k['kpi04']['total'])->toBe($total)                                            // heatmap
        ->and(array_sum($k['kpi04']['by_day']))->toBe($total)
        ->and(array_sum($k['kpi04']['by_hour']))->toBe($total);

    // KPI yang saling bergantung harus konsisten satu sama lain.
    $negatif = collect($k['kpi05']['items'])->firstWhere('sentiment', Sentiment::Negatif)['count'];
    expect($k['kpi06']['total'])->toBe($negatif)
        ->and($k['kpi07']['pending'])->toBe($byStatus[AspirationStatus::Pending->value])
        ->and($k['kpi07']['forwarded'] + $k['kpi07']['not_forwarded'])->toBe($k['kpi07']['pending'])
        ->and($k['kpi09']['total'])->toBe(
            $byStatus[AspirationStatus::Pending->value] + $byStatus[AspirationStatus::Approved->value] + $byStatus[AspirationStatus::InProgress->value]
        )
        ->and(array_sum(array_column($k['kpi09']['by_category'], 'total')))->toBe($k['kpi09']['total'])
        ->and($k['kpi09']['overdue'])->toBeLessThanOrEqual($k['kpi09']['total'])
        ->and($k['kpi10']['resolved'])->toBe($byStatus[AspirationStatus::Resolved->value])
        // KPI-11 and KPI-13 exclude appreciations (D-18), KPI-10 counts every resolved ticket.
        ->and($k['kpi11']['resolved'])->toBe($k['kpi10']['resolved'] - $appreciations)
        ->and($k['kpi11']['on_time'] + $k['kpi11']['late'])->toBe($k['kpi11']['resolved'])
        ->and(array_sum(array_column($k['kpi11']['by_category'], 'resolved')))->toBe($k['kpi11']['resolved'])
        ->and($k['kpi12']['rejected'])->toBe($byStatus[AspirationStatus::Rejected->value])
        ->and(array_sum(array_column($k['kpi12']['by_reason'], 'count')))->toBe($k['kpi12']['rejected'])
        ->and($k['kpi13']['resolved'])->toBe($k['kpi10']['resolved'] - $appreciations)
        ->and($k['kpi13']['with_evidence'] + $k['kpi13']['without_evidence'])->toBe($k['kpi13']['resolved']);

    // Corong penyelesaian dimulai dari total dan tidak pernah naik.
    $funnel = array_column($k['kpi10']['funnel'], 'count');
    expect($funnel[0])->toBe($total);
    for ($i = 1; $i < count($funnel); $i++) {
        expect($funnel[$i])->toBeLessThanOrEqual($funnel[$i - 1]);
    }

    // Semua persentase di rentang 0–100, dan persentase komposisi berjumlah ±100 (toleransi pembulatan).
    $percents = [
        ...array_column($k['kpi03']['items'], 'percent'),
        ...array_column($k['kpi05']['items'], 'percent'),
        ...array_column($k['kpi08']['items'], 'percent'),
        ...array_column($k['kpi12']['by_reason'], 'percent'),
        ...array_column($k['kpi10']['funnel'], 'percent'),
        ...array_column($k['kpi11']['by_category'], 'rate'),
        $k['kpi10']['rate'], $k['kpi11']['rate'], $k['kpi12']['rate'], $k['kpi13']['rate'],
    ];
    foreach ($percents as $percent) {
        expect($percent)->toBeGreaterThanOrEqual(0.0)->toBeLessThanOrEqual(100.0);
    }
    expect(kpiPercentSum($k['kpi03']['items']))->toBeGreaterThanOrEqual(99.5)->toBeLessThanOrEqual(100.5)
        ->and(kpiPercentSum($k['kpi05']['items']) + $k['kpi05']['unclassified']['percent'])->toBeGreaterThanOrEqual(99.5)->toBeLessThanOrEqual(100.5)
        ->and(kpiPercentSum($k['kpi08']['items']))->toBeGreaterThanOrEqual(99.5)->toBeLessThanOrEqual(100.5);
})->with([2026, 7, 41, 1999, 123456]);

it('jumlah hasil per kategori sama dengan hasil tanpa filter kategori', function (int $seed): void {
    KpiDataset::make($seed);
    $all = KpiFilter::between(KpiDataset::FROM, KpiDataset::TO);
    $dashboard = new KpiDashboard;
    $whole = $dashboard->build($all);

    $sum = ['total' => 0, 'resolved' => 0, 'rejected' => 0, 'backlog' => 0, 'negatif' => 0, 'on_time' => 0];
    foreach (Category::query()->pluck('id') as $categoryId) {
        $part = $dashboard->build($all->withCategory($categoryId));
        $sum['total'] += $part['kpi01']['total'];
        $sum['resolved'] += $part['kpi10']['resolved'];
        $sum['rejected'] += $part['kpi12']['rejected'];
        $sum['backlog'] += $part['kpi09']['total'];
        $sum['negatif'] += $part['kpi06']['total'];
        $sum['on_time'] += $part['kpi11']['on_time'];
    }

    expect($sum)->toBe([
        'total' => $whole['kpi01']['total'],
        'resolved' => $whole['kpi10']['resolved'],
        'rejected' => $whole['kpi12']['rejected'],
        'backlog' => $whole['kpi09']['total'],
        'negatif' => $whole['kpi06']['total'],
        'on_time' => $whole['kpi11']['on_time'],
    ]);
})->with([2026, 41]);

it('jumlah dua periode yang berurutan sama dengan periode gabungannya', function (int $seed): void {
    KpiDataset::make($seed);
    $dashboard = new KpiDashboard;

    $first = $dashboard->build(KpiFilter::between('2026-07-01', '2026-09-30'));
    $second = $dashboard->build(KpiFilter::between('2026-10-01', '2026-12-31'));
    $whole = $dashboard->build(KpiFilter::between('2026-07-01', '2026-12-31'));

    foreach ([['kpi01', 'total'], ['kpi10', 'resolved'], ['kpi12', 'rejected'], ['kpi06', 'total'], ['kpi11', 'on_time']] as [$kpi, $key]) {
        expect($first[$kpi][$key] + $second[$kpi][$key])->toBe($whole[$kpi][$key], "{$kpi}.{$key}");
    }
})->with([2026, 7]);

it('jumlah query dashboard tidak bertambah saat data bertambah (tanpa N+1)', function (): void {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        (new KpiDashboard)->build(KpiFilter::between(KpiDataset::FROM, KpiDataset::TO));
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $queries;
    };

    // Both sizes are large enough to reach every branch (eager loads only run when rows exist).
    KpiDataset::make(11, 120);
    $small = $count();

    KpiDataset::make(12, 360);
    $large = $count();

    expect($large)->toBe($small);
});

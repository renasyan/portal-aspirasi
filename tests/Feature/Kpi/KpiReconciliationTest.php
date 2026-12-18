<?php

declare(strict_types=1);

use App\Enums\AspirationStatus;
use App\Models\Aspiration;
use App\Models\Attachment;
use App\Queries\Kpi\Kpi01TotalAspirations;
use App\Queries\Kpi\Kpi02SubmissionTrend;
use App\Queries\Kpi\Kpi03ByCategory;
use App\Queries\Kpi\Kpi04SubmissionHeatmap;
use App\Queries\Kpi\Kpi05SentimentCount;
use App\Queries\Kpi\Kpi06NegativeTrend;
use App\Queries\Kpi\Kpi07AwaitingVerification;
use App\Queries\Kpi\Kpi08PriorityDistribution;
use App\Queries\Kpi\Kpi09Backlog;
use App\Queries\Kpi\Kpi10ResolutionRate;
use App\Queries\Kpi\Kpi11SlaAchievement;
use App\Queries\Kpi\Kpi12RejectionRate;
use App\Queries\Kpi\Kpi13ResolvedWithEvidence;
use App\Queries\Kpi\KpiFilter;
use App\Queries\Kpi\TrendGranularity;
use App\Support\WorkingDays;
use Carbon\CarbonImmutable;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KpiTargetSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SlaPolicySeeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Tests\Support\KpiDataset;

/*
 * Rekonsiliasi: setiap KPI dihitung ulang dengan cara lain (baris mentah dari database, dihitung di tes),
 * lalu dibandingkan dengan kelas Kpi01…Kpi13. Kalau rumus di salah satu sisi keliru, angkanya berbeda.
 */

/**
 * Raw rows of aspirations submitted within the period, read straight from the table (no model casts).
 *
 * @return Collection<int, object>
 */
function kpiRawRows(string $from, string $to): Collection
{
    return DB::table('aspirations')
        ->where('created_at', '>=', $from.' 00:00:00')
        ->where('created_at', '<=', $to.' 23:59:59')
        ->get();
}

function kpiRound(int $part, int $whole): float
{
    return $whole === 0 ? 0.0 : round($part / $whole * 100, 1);
}

/**
 * Per-month counts when the period is long enough to be shown per month, otherwise just the total
 * (shorter periods are bucketed per day/week, which is checked through the total).
 *
 * @param  Collection<int, object>  $rows
 * @return array<string, int>|int
 */
function kpiMonthlyOr(Collection $rows, string $from, string $to): array|int
{
    return KpiFilter::between($from, $to)->granularity() === TrendGranularity::Month
        ? $rows->countBy(fn (object $r): string => substr($r->created_at, 0, 7))->sortKeys()->all()
        : $rows->count();
}

/**
 * @param  array<string, mixed>  $trend
 * @return array<string, int>|int
 */
function kpiMonthlyOrTotal(array $trend, KpiFilter $filter): array|int
{
    return $filter->granularity() === TrendGranularity::Month
        ? array_filter(array_column($trend['points'], 'count', 'key'), fn (int $n): bool => $n > 0)
        : array_sum(array_column($trend['points'], 'count'));
}

/**
 * Independent expected values, computed from raw rows.
 *
 * @return array<string, mixed>
 */
function kpiExpected(string $from, string $to): array
{
    $rows = kpiRawRows($from, $to);
    $total = $rows->count();
    $label = fn (object $r): ?string => $r->sentiment_corrected ?? $r->sentiment;
    $status = fn (string $s): Collection => $rows->where('status', $s);
    $resolved = $status(AspirationStatus::Resolved->value);
    $withEvidence = DB::table('attachments')->where('type', Attachment::TYPE_EVIDENCE_RESOLUTION)->distinct()->pluck('aspiration_id')->all();
    $now = now()->format('Y-m-d H:i:s');

    $decided = Aspiration::query()->whereIn('id', $rows->pluck('id'))->whereNotNull('decided_at')->get();

    return [
        'kpi01' => $total,
        'kpi02_months' => kpiMonthlyOr($rows, $from, $to),
        'kpi03' => $rows->countBy('category_id')->map(fn (int $n): array => [$n, kpiRound($n, $total)])->sortKeys()->all(),
        'kpi04_days' => $rows->countBy(fn (object $r): int => (int) date('N', strtotime(substr($r->created_at, 0, 10))))->sortKeys()->all(),
        'kpi04_hours' => $rows->countBy(fn (object $r): int => (int) substr($r->created_at, 11, 2))->sortKeys()->all(),
        'kpi05' => collect(['negatif', 'netral', 'positif'])->mapWithKeys(fn (string $s): array => [$s => $rows->filter(fn ($r) => $label($r) === $s)->count()])->all(),
        'kpi05_unclassified' => $rows->filter(fn ($r) => $label($r) === null)->count(),
        'kpi06_months' => kpiMonthlyOr($rows->filter(fn ($r) => $label($r) === 'negatif'), $from, $to),
        'kpi07_pending' => $status('pending')->count(),
        'kpi07_forwarded' => $status('pending')->whereNotNull('forwarded_at')->count(),
        'kpi07_response' => $decided->isEmpty() ? null : round($decided->avg(fn (Aspiration $a): int => WorkingDays::workingDaysBetween($a->created_at, $a->decided_at)), 2),
        'kpi08' => $rows->whereNotNull('priority')->countBy('priority')->sortKeys()->all(),
        'kpi09_total' => $rows->whereIn('status', ['pending', 'approved', 'in_progress'])->count(),
        'kpi09_overdue' => $rows->whereIn('status', ['pending', 'approved', 'in_progress'])->filter(fn ($r) => $r->sla_due_at !== null && $r->sla_due_at < $now)->count(),
        'kpi10_rate' => kpiRound($resolved->count(), $total),
        'kpi10_funnel' => [
            $total,
            $rows->whereIn('status', ['approved', 'in_progress', 'resolved'])->count(),
            $rows->whereIn('status', ['in_progress', 'resolved'])->count(),
            $resolved->count(),
        ],
        'kpi11_on_time' => $resolved->where('is_appreciation', false)->filter(fn ($r) => $r->sla_due_at !== null && $r->resolved_at !== null && $r->resolved_at <= $r->sla_due_at)->count(),
        'kpi11_resolved' => $resolved->where('is_appreciation', false)->whereNotNull('resolved_at')->count(),
        'kpi12' => $status('rejected')->countBy('rejection_reason')->sortKeys()->all(),
        'kpi13' => $resolved->where('is_appreciation', false)->filter(fn ($r) => in_array($r->id, $withEvidence, false))->count(),
    ];
}

/**
 * Values produced by the application's KPI classes, reshaped like kpiExpected().
 *
 * @return array<string, mixed>
 */
function kpiActual(string $from, string $to): array
{
    $f = KpiFilter::between($from, $to);
    $k02 = (new Kpi02SubmissionTrend)->get(KpiFilter::between($from, $to));
    $k03 = (new Kpi03ByCategory)->get($f);
    $k04 = (new Kpi04SubmissionHeatmap)->get($f);
    $k05 = (new Kpi05SentimentCount)->get($f);
    $k06 = (new Kpi06NegativeTrend)->get($f);
    $k07 = (new Kpi07AwaitingVerification)->get($f);
    $k08 = (new Kpi08PriorityDistribution)->get($f);
    $k09 = (new Kpi09Backlog)->get($f);
    $k10 = (new Kpi10ResolutionRate)->get($f);
    $k11 = (new Kpi11SlaAchievement)->get($f);
    $k12 = (new Kpi12RejectionRate)->get($f);
    $nonZero = fn (array $a): array => array_filter($a, fn (int $n): bool => $n > 0);

    return [
        'kpi01' => (new Kpi01TotalAspirations)->get($f)['total'],
        'kpi02_months' => kpiMonthlyOrTotal($k02, $f),
        'kpi03' => collect($k03['items'])->filter(fn ($i) => $i['count'] > 0)->mapWithKeys(fn ($i) => [$i['category_id'] => [$i['count'], $i['percent']]])->sortKeys()->all(),
        'kpi04_days' => $nonZero($k04['by_day']),
        'kpi04_hours' => $nonZero($k04['by_hour']),
        'kpi05' => collect($k05['items'])->mapWithKeys(fn ($i) => [$i['sentiment']->value => $i['count']])->sortKeys()->all(),
        'kpi05_unclassified' => $k05['unclassified']['count'],
        'kpi06_months' => kpiMonthlyOrTotal($k06, $f),
        'kpi07_pending' => $k07['pending'],
        'kpi07_forwarded' => $k07['forwarded'],
        'kpi07_response' => $k07['average_first_response_days'],
        'kpi08' => collect($k08['items'])->filter(fn ($i) => $i['count'] > 0)->mapWithKeys(fn ($i) => [$i['priority']->value => $i['count']])->sortKeys()->all(),
        'kpi09_total' => $k09['total'],
        'kpi09_overdue' => $k09['overdue'],
        'kpi10_rate' => $k10['rate'],
        'kpi10_funnel' => array_column($k10['funnel'], 'count'),
        'kpi11_on_time' => $k11['on_time'],
        'kpi11_resolved' => $k11['resolved'],
        'kpi12' => collect($k12['by_reason'])->filter(fn ($r) => $r['count'] > 0)->mapWithKeys(fn ($r) => [$r['reason']->value => $r['count']])->sortKeys()->all(),
        'kpi13' => (new Kpi13ResolvedWithEvidence)->get($f)['with_evidence'],
    ];
}

function kpiAssertReconciled(string $from, string $to): void
{
    $expected = kpiExpected($from, $to);
    $actual = kpiActual($from, $to);
    $expected['kpi05'] = collect($expected['kpi05'])->sortKeys()->all();

    foreach ($expected as $key => $value) {
        expect($actual[$key])->toEqual($value, "{$key} berbeda antara perhitungan aplikasi dan perhitungan ulang");
    }
}

it('cocok dengan perhitungan ulang pada data demo', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-31 17:00:00', 'Asia/Jakarta'));
    $this->seed(DatabaseSeeder::class);

    kpiAssertReconciled('2026-07-01', '2026-12-31');
    kpiAssertReconciled('2026-10-01', '2026-11-15');
});

it('cocok dengan perhitungan ulang pada data acak', function (int $seed): void {
    $this->seed([RoleSeeder::class, CategorySeeder::class, SlaPolicySeeder::class, KpiTargetSeeder::class]);
    $this->travelTo(CarbonImmutable::parse('2027-01-10 10:00:00', 'Asia/Jakarta'));
    KpiDataset::make($seed);

    kpiAssertReconciled(KpiDataset::FROM, KpiDataset::TO);
    kpiAssertReconciled('2026-08-15', '2026-11-30');
})->with([2026, 7, 41]);

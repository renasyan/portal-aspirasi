<?php

declare(strict_types=1);

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\Sentiment;
use App\Models\Aspiration;
use App\Models\Holiday;
use App\Queries\Kpi\Kpi05SentimentCount;
use App\Queries\Kpi\Kpi06NegativeTrend;
use App\Queries\Kpi\Kpi07AwaitingVerification;
use App\Queries\Kpi\Kpi08PriorityDistribution;
use App\Queries\Kpi\Kpi09Backlog;
use App\Queries\Kpi\KpiFilter;
use App\Queries\Kpi\KpiQuery;
use App\Queries\Kpi\TrendGranularity;
use App\Support\WorkingDays;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KpiTargetSeeder;

/**
 * @param  array<string, mixed>  $attributes
 */
function kpiAspiration(string $submittedAt, array $attributes = [], ?callable $state = null): Aspiration
{
    $factory = Aspiration::factory();
    $factory = $state ? $state($factory) : $factory;

    $aspiration = $factory->create($attributes);
    $aspiration->created_at = CarbonImmutable::parse($submittedAt, 'Asia/Jakarta');
    $aspiration->save();

    return $aspiration;
}

describe('data demo (demo-data.md)', function (): void {
    beforeEach(function (): void {
        $this->travelTo(CarbonImmutable::parse('2026-12-31 17:00:00', 'Asia/Jakarta'));
        $this->seed(DatabaseSeeder::class);
        $this->semester = KpiFilter::between('2026-07-01', '2026-12-31');
    });

    it('KPI-05 menghitung Negatif 50,0% · Netral 33,3% · Positif 16,7%', function (): void {
        $kpi = (new Kpi05SentimentCount)->get($this->semester);

        expect($kpi['total'])->toBe(60)
            ->and(array_map(fn (array $i): array => [$i['sentiment'], $i['count'], $i['percent']], $kpi['items']))->toBe([
                [Sentiment::Negatif, 30, 50.0],
                [Sentiment::Netral, 20, 33.3],
                [Sentiment::Positif, 10, 16.7],
            ])
            ->and($kpi['unclassified'])->toBe(['count' => 0, 'percent' => 0.0]);
    });

    it('KPI-06 menjumlahkan 30 aspirasi negatif per bulan selama satu semester', function (): void {
        $kpi = (new Kpi06NegativeTrend)->get($this->semester);

        expect($kpi['granularity'])->toBe(TrendGranularity::Month)
            ->and($kpi['points'])->toHaveCount(6)
            ->and($kpi['total'])->toBe(30);
    });

    it('KPI-07 menghitung 12 menunggu verifikasi dan respons awal 2,31 hari kerja ≤ target 3', function (): void {
        $kpi = (new Kpi07AwaitingVerification)->get($this->semester);

        $expectedAverage = round(
            Aspiration::query()->whereNotNull('decided_at')->get()
                ->avg(fn (Aspiration $a): int => WorkingDays::workingDaysBetween($a->created_at, $a->decided_at)),
            2,
        );

        expect($kpi['pending'])->toBe(12)
            ->and($kpi['forwarded'])->toBe(8)
            ->and($kpi['not_forwarded'])->toBe(4)
            ->and($kpi['decided'])->toBe(48)
            ->and($kpi['average_first_response_days'])->toBe(2.31)
            ->and($kpi['average_first_response_days'])->toBe($expectedAverage)
            ->and($kpi['target'])->toBe(3.0)
            ->and($kpi['meets_target'])->toBeTrue()
            ->and($kpi['average_waiting_days'])->toBeGreaterThan(0.0);
    });

    it('KPI-08 menghitung Tinggi 23,2% · Sedang 48,2% · Rendah 28,6% dari 56 aspirasi', function (): void {
        $kpi = (new Kpi08PriorityDistribution)->get($this->semester);

        expect($kpi['total'])->toBe(56)
            ->and($kpi['unset'])->toBe(4)
            ->and(array_map(fn (array $i): array => [$i['priority'], $i['count'], $i['percent']], $kpi['items']))->toBe([
                [Priority::Tinggi, 13, 23.2],
                [Priority::Sedang, 27, 48.2],
                [Priority::Rendah, 16, 28.6],
            ]);
    });

    it('KPI-09 menghitung backlog 22 per status dan per kategori dengan 3 tiket lewat SLA', function (): void {
        $kpi = (new Kpi09Backlog)->get($this->semester);

        expect($kpi['total'])->toBe(22)
            ->and($kpi['by_status'])->toBe([
                AspirationStatus::Pending->value => 12,
                AspirationStatus::Approved->value => 4,
                AspirationStatus::InProgress->value => 6,
            ])
            ->and(array_sum(array_column($kpi['by_category'], 'total')))->toBe(22)
            ->and($kpi['overdue'])->toBe(3);

        foreach ($kpi['by_category'] as $category) {
            expect(array_sum($category['by_status']))->toBe($category['total']);
        }
    });

    it('KPI-09 menampilkan 10 backlog tertua dari Oktober tanpa identitas pengirim (WV-14)', function (): void {
        $oldest = (new Kpi09Backlog)->get($this->semester)['oldest'];
        $octStart = CarbonImmutable::parse('2026-10-01 00:00:00', 'Asia/Jakarta');

        expect($oldest)->toHaveCount(Kpi09Backlog::OLDEST_LIMIT)
            ->and(collect($oldest)->pluck('submitted_at')->every(fn (CarbonImmutable $d): bool => $d->greaterThanOrEqualTo($octStart)))->toBeTrue()
            ->and(collect($oldest)->filter(fn (array $item): bool => $item['is_overdue'])->every(fn (array $item): bool => $item['priority'] === Priority::Tinggi))->toBeTrue();

        $dates = array_map(fn (array $item): int => $item['submitted_at']->getTimestamp(), $oldest);
        $sorted = $dates;
        sort($sorted);
        expect($dates)->toBe($sorted);

        foreach ($oldest as $item) {
            expect(array_keys($item))->not->toContain('user_id', 'name', 'username', 'user');
        }
    });
});

describe('data terkontrol', function (): void {
    it('KPI-05 memakai label koreksi PJ dan memisahkan aspirasi yang belum terklasifikasi', function (): void {
        kpiAspiration('2026-11-02 09:00', ['sentiment' => Sentiment::Negatif, 'sentiment_corrected' => Sentiment::Positif]);
        kpiAspiration('2026-11-02 09:00', ['sentiment' => Sentiment::Negatif]);
        kpiAspiration('2026-11-02 09:00', ['sentiment' => null]);
        kpiAspiration('2026-11-02 09:00', ['sentiment' => null]);

        $kpi = (new Kpi05SentimentCount)->get(KpiFilter::between('2026-11-01', '2026-11-30'));

        expect(array_column($kpi['items'], 'count'))->toBe([1, 0, 1])
            ->and($kpi['items'][0]['percent'])->toBe(25.0)
            ->and($kpi['unclassified'])->toBe(['count' => 2, 'percent' => 50.0]);
    });

    it('KPI-06 menghitung perubahan dari titik pertama ke titik terakhir', function (): void {
        foreach (range(1, 5) as $i) {
            kpiAspiration('2026-07-10 09:00', ['sentiment' => Sentiment::Negatif]);
        }
        foreach (range(1, 3) as $i) {
            kpiAspiration('2026-09-10 09:00', ['sentiment' => Sentiment::Negatif]);
        }
        kpiAspiration('2026-09-10 09:00', ['sentiment' => Sentiment::Negatif, 'sentiment_corrected' => Sentiment::Netral]);
        kpiAspiration('2026-08-10 09:00', ['sentiment' => Sentiment::Positif]);

        $kpi = (new Kpi06NegativeTrend)->get(KpiFilter::between('2026-07-01', '2026-09-30'));

        expect($kpi['granularity'])->toBe(TrendGranularity::Week)
            ->and($kpi['total'])->toBe(8);

        $monthly = (new Kpi06NegativeTrend)->get(KpiFilter::between('2026-07-01', '2026-12-31'));

        expect(array_column($monthly['points'], 'count'))->toBe([5, 0, 3, 0, 0, 0])
            ->and($monthly['change_percent'])->toBe(-100.0);
    });

    it('KPI-07 menghitung hari tunggu dengan melompati akhir pekan dan hari libur', function (): void {
        Holiday::query()->create(['date' => '2026-11-04', 'description' => 'Libur uji']);
        $this->travelTo(CarbonImmutable::parse('2026-11-09 10:00:00', 'Asia/Jakarta')); // Senin

        // Senin 2 Nov → Senin 9 Nov: Sel, Kam, Jum, Sen = 4 hari kerja (Rabu libur, Sab-Min dilewati)
        kpiAspiration('2026-11-02 09:00', [], fn ($f) => $f->pending());
        // Jumat 6 Nov → Senin 9 Nov = 1 hari kerja
        kpiAspiration('2026-11-06 09:00', [], fn ($f) => $f->forwarded());

        $kpi = (new Kpi07AwaitingVerification)->get(KpiFilter::between('2026-11-01', '2026-11-30'));

        expect($kpi['pending'])->toBe(2)
            ->and($kpi['forwarded'])->toBe(1)
            ->and($kpi['not_forwarded'])->toBe(1)
            ->and($kpi['average_waiting_days'])->toBe(2.5)
            ->and($kpi['decided'])->toBe(0)
            ->and($kpi['average_first_response_days'])->toBeNull()
            ->and($kpi['meets_target'])->toBeNull();
    });

    it('KPI-07 menandai respons awal di atas target 3 hari kerja', function (): void {
        $this->seed(KpiTargetSeeder::class);

        $late = kpiAspiration('2026-11-02 09:00', [], fn ($f) => $f->approved());
        $late->update(['decided_at' => CarbonImmutable::parse('2026-11-09 09:00', 'Asia/Jakarta')]); // 5 hari kerja

        $kpi = (new Kpi07AwaitingVerification)->get(KpiFilter::between('2026-11-01', '2026-11-30'));

        expect($kpi['average_first_response_days'])->toBe(5.0)
            ->and($kpi['meets_target'])->toBeFalse();
    });

    it('KPI-08 hanya menghitung prioritas final dari PJ', function (): void {
        kpiAspiration('2026-11-02 09:00', ['priority' => Priority::Tinggi]);
        kpiAspiration('2026-11-02 09:00', ['priority' => Priority::Rendah]);
        kpiAspiration('2026-11-02 09:00', ['priority' => null, 'priority_suggested' => Priority::Tinggi]);

        $kpi = (new Kpi08PriorityDistribution)->get(KpiFilter::between('2026-11-01', '2026-11-30'));

        expect($kpi['total'])->toBe(2)
            ->and($kpi['unset'])->toBe(1)
            ->and(array_column($kpi['items'], 'percent'))->toBe([50.0, 0.0, 50.0]);
    });

    it('KPI-09 tidak menghitung aspirasi yang sudah selesai atau ditolak', function (): void {
        $this->travelTo(CarbonImmutable::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));

        $overdue = kpiAspiration('2026-11-02 09:00', [], fn ($f) => $f->inProgress()->tinggi());
        $overdue->update(['sla_due_at' => CarbonImmutable::parse('2026-11-05 09:00', 'Asia/Jakarta')]);
        kpiAspiration('2026-11-10 09:00', [], fn ($f) => $f->pending());
        kpiAspiration('2026-11-03 09:00', [], fn ($f) => $f->resolved());
        kpiAspiration('2026-11-03 09:00', [], fn ($f) => $f->rejected());

        $kpi = (new Kpi09Backlog)->get(KpiFilter::between('2026-11-01', '2026-11-30'));

        expect($kpi['total'])->toBe(2)
            ->and($kpi['overdue'])->toBe(1)
            ->and($kpi['oldest'])->toHaveCount(2)
            ->and($kpi['oldest'][0]['ticket_code'])->toBe($overdue->ticket_code)
            ->and($kpi['oldest'][0]['is_overdue'])->toBeTrue()
            ->and($kpi['oldest'][1]['is_overdue'])->toBeFalse();
    });

    it('menghitung hari kerja sama persis dengan WorkingDays', function (): void {
        Holiday::query()->create(['date' => '2026-12-25', 'description' => 'Natal']);

        $probe = new class extends KpiQuery
        {
            public function days(CarbonImmutable $a, CarbonImmutable $b): int
            {
                return $this->workingDaysBetween($a, $b);
            }
        };

        $pairs = [
            ['2026-12-21 09:00', '2026-12-28 09:00'],
            ['2026-12-24 23:00', '2026-12-26 01:00'],
            ['2026-12-28 09:00', '2026-12-21 09:00'],
            ['2026-12-21 09:00', '2026-12-21 17:00'],
        ];

        foreach ($pairs as [$from, $to]) {
            $a = CarbonImmutable::parse($from, 'Asia/Jakarta');
            $b = CarbonImmutable::parse($to, 'Asia/Jakarta');

            expect($probe->days($a, $b))->toBe(WorkingDays::workingDaysBetween($a, $b));
        }
    });
});

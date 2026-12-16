<?php

declare(strict_types=1);

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\Sentiment;
use App\Models\Aspiration;
use App\Models\Category;
use App\Queries\Kpi\Kpi01TotalAspirations;
use App\Queries\Kpi\Kpi02SubmissionTrend;
use App\Queries\Kpi\Kpi03ByCategory;
use App\Queries\Kpi\Kpi04SubmissionHeatmap;
use App\Queries\Kpi\KpiFilter;
use App\Queries\Kpi\TrendGranularity;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;

const KPI_TEST_TZ = 'Asia/Jakarta';

/**
 * Create one aspiration submitted at a fixed wall-clock time (Asia/Jakarta).
 *
 * @param  array<string, mixed>  $attributes
 */
function kpiSubmittedAt(string $moment, array $attributes = []): Aspiration
{
    $aspiration = Aspiration::factory()->create($attributes);
    $aspiration->created_at = CarbonImmutable::parse($moment, KPI_TEST_TZ);
    $aspiration->save();

    return $aspiration;
}

describe('data demo (demo-data.md)', function (): void {
    beforeEach(function (): void {
        $this->travelTo(CarbonImmutable::parse('2026-12-31 17:00:00', KPI_TEST_TZ));
        $this->seed(DatabaseSeeder::class);
        $this->semester = KpiFilter::between('2026-07-01', '2026-12-31');
    });

    it('KPI-01 menghitung 60 aspirasi masuk, rata-rata 10 per bulan, tanpa target', function (): void {
        $kpi = (new Kpi01TotalAspirations)->get($this->semester);

        expect($kpi)->toBe([
            'total' => 60,
            'target' => null,
            'average_per_month' => 10.0,
        ]);
    });

    it('KPI-02 memakai satuan bulan untuk satu semester dan cocok dengan komposisi bulan masuk', function (): void {
        $kpi = (new Kpi02SubmissionTrend)->get($this->semester);

        expect($kpi['granularity'])->toBe(TrendGranularity::Month)
            ->and(array_column($kpi['points'], 'count', 'key'))->toBe([
                '2026-07' => 6,
                '2026-08' => 12,
                '2026-09' => 10,
                '2026-10' => 12,
                '2026-11' => 12,
                '2026-12' => 8,
            ])
            ->and($kpi['total'])->toBe(60)
            ->and($kpi['average'])->toBe(10.0)
            // Rata-rata bergerak 3 titik: (6) Â· (6+12)/2 Â· (6+12+10)/3 Â· (12+10+12)/3 Â· (10+12+12)/3 Â· (12+12+8)/3
            ->and(array_column($kpi['points'], 'moving_average'))->toBe([6.0, 9.0, 9.3, 11.3, 11.3, 10.7]);
    });

    it('KPI-03 mengurutkan kategori dari yang terbanyak dengan Fasilitas 20 (33,3%)', function (): void {
        $kpi = (new Kpi03ByCategory)->get($this->semester);

        expect($kpi['total'])->toBe(60)
            ->and(array_map(fn (array $item): array => [$item['name'], $item['count'], $item['percent']], $kpi['items']))
            ->toBe([
                ['Fasilitas dan Infrastruktur', 20, 33.3],
                ['Akademik dan Pembelajaran', 18, 30.0],
                ['Kesiswaan dan Kedisiplinan', 6, 10.0],
                ['Lingkungan dan Kebersihan', 6, 10.0],
                ['Keamanan dan Kenyamanan', 5, 8.3],
                ['Pelayanan dan Informasi Sekolah', 5, 8.3],
            ]);
    });

    it('KPI-04 memetakan 60 aspirasi ke jam sekolah 08.00â€“15.59', function (): void {
        $kpi = (new Kpi04SubmissionHeatmap)->get($this->semester);

        expect($kpi['total'])->toBe(60)
            ->and(array_sum($kpi['by_hour']))->toBe(60)
            ->and(array_sum(array_slice($kpi['by_hour'], 8, 8)))->toBe(60)
            ->and($kpi['cells'])->toHaveCount(7)
            ->and($kpi['peak_day'])->toBeBetween(1, 7)
            ->and($kpi['peak_hour'])->toBeBetween(8, 15);
    });

    it('filter kategori menyaring seluruh KPI kelompok A', function (): void {
        $fasilitas = Category::query()->where('name', 'Fasilitas dan Infrastruktur')->value('id');
        $filter = $this->semester->withCategory($fasilitas);

        $kpi03 = (new Kpi03ByCategory)->get($filter);

        expect((new Kpi01TotalAspirations)->get($filter)['total'])->toBe(20)
            ->and((new Kpi02SubmissionTrend)->get($filter)['total'])->toBe(20)
            ->and((new Kpi04SubmissionHeatmap)->get($filter)['total'])->toBe(20)
            ->and($kpi03['items'])->toHaveCount(1)
            ->and($kpi03['items'][0]['percent'])->toBe(100.0);
    });

    it('filter periode Oktoberâ€“Desember menghasilkan 32 aspirasi', function (): void {
        $filter = KpiFilter::between('2026-10-01', '2026-12-31');

        expect((new Kpi01TotalAspirations)->get($filter))->toBe([
            'total' => 32,
            'target' => null,
            'average_per_month' => 10.7,
        ]);
    });

    it('filter sentimen, status, dan prioritas cocok dengan komposisi data demo', function (): void {
        $kpi01 = new Kpi01TotalAspirations;
        $between = fn (array $extra): KpiFilter => KpiFilter::between('2026-07-01', '2026-12-31', ...$extra);

        expect($kpi01->get($between(['sentiment' => Sentiment::Negatif]))['total'])->toBe(30)
            ->and($kpi01->get($between(['sentiment' => Sentiment::Positif]))['total'])->toBe(10)
            ->and($kpi01->get($between(['status' => AspirationStatus::Resolved]))['total'])->toBe(30)
            ->and($kpi01->get($between(['status' => AspirationStatus::Pending]))['total'])->toBe(12)
            ->and($kpi01->get($between(['priority' => Priority::Tinggi]))['total'])->toBeGreaterThanOrEqual(13);
    });
});

describe('data terkontrol', function (): void {
    it('KPI-04 menaruh aspirasi pada sel hari Ã— jam sesuai waktu kirim WIB', function (): void {
        kpiSubmittedAt('2026-11-02 08:15'); // Senin
        kpiSubmittedAt('2026-11-02 08:45'); // Senin
        kpiSubmittedAt('2026-11-04 13:05'); // Rabu
        kpiSubmittedAt('2026-11-08 20:30'); // Minggu

        $kpi = (new Kpi04SubmissionHeatmap)->get(KpiFilter::between('2026-11-01', '2026-11-30'));

        expect($kpi['cells'][1][8])->toBe(2)
            ->and($kpi['cells'][3][13])->toBe(1)
            ->and($kpi['cells'][7][20])->toBe(1)
            ->and($kpi['by_day'])->toBe([1 => 2, 2 => 0, 3 => 1, 4 => 0, 5 => 0, 6 => 0, 7 => 1])
            ->and($kpi['max'])->toBe(2)
            ->and($kpi['peak_day'])->toBe(1)
            ->and($kpi['peak_hour'])->toBe(8);
    });

    it('KPI-04 dan KPI-03 tetap aman tanpa data', function (): void {
        $filter = KpiFilter::between('2026-11-01', '2026-11-30');

        $heatmap = (new Kpi04SubmissionHeatmap)->get($filter);
        $categories = (new Kpi03ByCategory)->get($filter);

        expect($heatmap['total'])->toBe(0)
            ->and($heatmap['peak_day'])->toBeNull()
            ->and($heatmap['peak_hour'])->toBeNull()
            ->and($categories['total'])->toBe(0)
            ->and(collect($categories['items'])->every(fn (array $item): bool => $item['percent'] === 0.0))->toBeTrue();
    });

    it('KPI-02 memilih satuan jam, hari, minggu, atau bulan sesuai panjang periode', function (): void {
        expect(KpiFilter::between('2026-11-02', '2026-11-02')->granularity())->toBe(TrendGranularity::Hour)
            ->and(KpiFilter::between('2026-11-01', '2026-11-30')->granularity())->toBe(TrendGranularity::Day)
            ->and(KpiFilter::between('2026-10-01', '2026-12-31')->granularity())->toBe(TrendGranularity::Week)
            ->and(KpiFilter::between('2026-07-01', '2026-12-31')->granularity())->toBe(TrendGranularity::Month);
    });

    it('KPI-02 mengisi titik kosong dengan nol pada satuan hari', function (): void {
        kpiSubmittedAt('2026-11-02 09:00');
        kpiSubmittedAt('2026-11-02 10:00');
        kpiSubmittedAt('2026-11-04 09:00');

        $kpi = (new Kpi02SubmissionTrend)->get(KpiFilter::between('2026-11-01', '2026-11-05'));

        expect($kpi['granularity'])->toBe(TrendGranularity::Day)
            ->and(array_column($kpi['points'], 'count', 'key'))->toBe([
                '2026-11-01' => 0,
                '2026-11-02' => 2,
                '2026-11-03' => 0,
                '2026-11-04' => 1,
                '2026-11-05' => 0,
            ])
            ->and($kpi['average'])->toBe(0.6);
    });

    it('KPI-02 satuan jam memakai jam WIB pada filter satu hari', function (): void {
        kpiSubmittedAt('2026-11-02 00:30');
        kpiSubmittedAt('2026-11-02 23:59');
        kpiSubmittedAt('2026-11-03 00:00'); // di luar periode

        $kpi = (new Kpi02SubmissionTrend)->get(KpiFilter::between('2026-11-02', '2026-11-02'));

        expect($kpi['points'])->toHaveCount(24)
            ->and($kpi['points'][0]['count'])->toBe(1)
            ->and($kpi['points'][23]['count'])->toBe(1)
            ->and($kpi['total'])->toBe(2);
    });

    it('filter sentimen memakai label koreksi PJ bila ada', function (): void {
        kpiSubmittedAt('2026-11-02 09:00', ['sentiment' => Sentiment::Negatif]);
        kpiSubmittedAt('2026-11-02 09:00', ['sentiment' => Sentiment::Negatif, 'sentiment_corrected' => Sentiment::Netral]);
        kpiSubmittedAt('2026-11-02 09:00', ['sentiment' => Sentiment::Positif]);

        $kpi01 = new Kpi01TotalAspirations;
        $negatif = KpiFilter::between('2026-11-01', '2026-11-30', sentiment: Sentiment::Negatif);
        $netral = KpiFilter::between('2026-11-01', '2026-11-30', sentiment: Sentiment::Netral);

        expect($kpi01->get($negatif)['total'])->toBe(1)
            ->and($kpi01->get($netral)['total'])->toBe(1);
    });

    it('filter prioritas memakai saran urgensi bila PJ belum menetapkan prioritas', function (): void {
        kpiSubmittedAt('2026-11-02 09:00', ['priority' => Priority::Tinggi, 'priority_suggested' => Priority::Rendah]);
        kpiSubmittedAt('2026-11-02 09:00', ['priority' => null, 'priority_suggested' => Priority::Tinggi]);
        kpiSubmittedAt('2026-11-02 09:00', ['priority' => Priority::Rendah, 'priority_suggested' => Priority::Tinggi]);

        $filter = KpiFilter::between('2026-11-01', '2026-11-30', priority: Priority::Tinggi);

        expect((new Kpi01TotalAspirations)->get($filter)['total'])->toBe(2);
    });

    it('menolak periode yang tanggal akhirnya sebelum tanggal mulai', function (): void {
        KpiFilter::between('2026-12-31', '2026-07-01');
    })->throws(InvalidArgumentException::class);
});

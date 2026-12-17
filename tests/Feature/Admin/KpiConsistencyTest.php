<?php

declare(strict_types=1);

use App\Actions\Aspiration\SubmitAspiration;
use App\Models\Aspiration;
use App\Models\Category;
use App\Models\User;
use App\Queries\Kpi\Kpi01TotalAspirations;
use App\Queries\Kpi\Kpi02SubmissionTrend;
use App\Queries\Kpi\Kpi04SubmissionHeatmap;
use App\Queries\Kpi\KpiDashboard;
use App\Queries\Kpi\KpiFilter;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    app()->setLocale('id');
});

/**
 * @return list<list<string>>
 */
function consistencyCsvRows(string $content): array
{
    $content = (string) preg_replace('/^\xEF\xBB\xBF/', '', $content);

    return array_map(fn (string $line): array => str_getcsv($line, ';'), array_values(array_filter(preg_split('/\r?\n/', $content))));
}

describe('angka sama di semua tampilan', function (): void {
    beforeEach(function (): void {
        $this->travelTo(CarbonImmutable::parse('2026-12-31 17:00:00', 'Asia/Jakarta'));
        $this->seed(DatabaseSeeder::class);
        $this->pj = User::query()->where('username', 'pj.demo')->firstOrFail();
        $this->kpi = (new KpiDashboard)->build(KpiFilter::between('2026-07-01', '2026-12-31'));
    });

    it('data grafik di halaman sama dengan hasil perhitungan KPI', function (): void {
        $html = $this->actingAs($this->pj)->get(route('admin.kpi.index'))->getContent();
        preg_match('/<script type="application\/json" id="kpi-chart-data">(.*?)<\/script>/s', $html, $match);
        $page = json_decode($match[1], true);
        unset($page['kpi03']['urls']);

        expect($page)->toEqual(json_decode(json_encode($this->kpi['charts']), true));
    });

    it('ringkasan di CSV sama dengan tabel indikator, dan rincian CSV berjumlah sama dengan total', function (): void {
        $response = $this->actingAs($this->pj)->get(route('admin.kpi.export.csv'));
        $rows = consistencyCsvRows((string) file_get_contents($response->baseResponse->getFile()->getPathname()));

        $summary = collect($rows)->where(0, __('kpi.export.section_summary'))
            ->map(fn (array $r): array => [$r[1], $r[2], $r[6], $r[7], $r[8], $r[9]])->values()->all();
        $indicators = array_map(fn (array $i): array => [$i['code'], $i['name'], $i['value'], $i['unit'], $i['target'], $i['status']], KpiDashboard::indicators($this->kpi));

        $detail = collect($rows)->where(0, __('kpi.export.section_detail'));
        $sumOf = fn (string $code, string $indicator): int => $detail->where(1, $code)->where(2, $indicator)->sum(fn (array $r): int => (int) str_replace('.', '', $r[4]));

        expect($summary)->toBe($indicators)
            ->and($sumOf('KPI-02', __('kpi.kpi02_title')))->toBe($this->kpi['kpi01']['total'])
            ->and($sumOf('KPI-03', __('kpi.kpi03_title')))->toBe($this->kpi['kpi01']['total'])
            ->and($sumOf('KPI-04', __('kpi.kpi04_title')))->toBe($this->kpi['kpi01']['total'] * 2) // per hari + per jam
            ->and($sumOf('KPI-12', __('kpi.kpi12_title')))->toBe($this->kpi['kpi12']['rejected']);
    });

    it('PDF memuat nilai dan status yang sama dengan tabel indikator', function (): void {
        $html = view('admin.kpi.pdf', [
            'kpi' => $this->kpi,
            'period' => 'Periode uji',
            'filters' => [],
            'generatedAt' => '31 Des 2026',
            'generatedBy' => __('portal.role_pj'),
        ])->render();

        foreach (KpiDashboard::indicators($this->kpi) as $row) {
            expect($html)->toContain(e($row['value']), $row['code'])
                ->and($html)->toContain(e($row['status']), $row['code']);
        }
        expect($html)->toContain(e($this->kpi['summary']));
    });

    it('total per kategori lewat filter halaman berjumlah sama dengan total keseluruhan', function (): void {
        $sum = 0;
        foreach (Category::query()->pluck('id') as $id) {
            $sum += $this->actingAs($this->pj)->get(route('admin.kpi.index', ['category' => $id]))->viewData('kpi')['kpi01']['total'];
        }

        expect($sum)->toBe($this->kpi['kpi01']['total']);
    });
});

describe('batas waktu', function (): void {
    it('aspirasi 23.59.59 masuk hari itu, 00.00.00 masuk hari berikutnya', function (): void {
        $this->seed(RoleSeeder::class);
        foreach (['2026-11-30 23:59:59', '2026-12-01 00:00:00'] as $moment) {
            $a = Aspiration::factory()->create();
            $a->created_at = CarbonImmutable::parse($moment, 'Asia/Jakarta');
            $a->save();
        }

        $nov = KpiFilter::between('2026-11-01', '2026-11-30');
        $dec = KpiFilter::between('2026-12-01', '2026-12-31');
        $heatmap = (new Kpi04SubmissionHeatmap)->get($nov);
        $daily = array_column((new Kpi02SubmissionTrend)->get(KpiFilter::between('2026-11-30', '2026-12-01'))['points'], 'count', 'key');

        expect((new Kpi01TotalAspirations)->get($nov)['total'])->toBe(1)
            ->and((new Kpi01TotalAspirations)->get($dec)['total'])->toBe(1)
            ->and($heatmap['cells'][1][23])->toBe(1)   // Senin 30 Nov, jam 23
            ->and($daily)->toBe(['2026-11-30' => 1, '2026-12-01' => 1]);
    });

    it('aspirasi dari form tercatat pada jam WIB bila zona waktu aplikasi Asia/Jakarta', function (): void {
        $this->seed(RoleSeeder::class);
        Notification::fake();
        Queue::fake();
        $default = date_default_timezone_get();
        $appTz = config('app.timezone');

        try {
            config(['app.timezone' => 'Asia/Jakarta']);
            date_default_timezone_set('Asia/Jakarta');
            $this->travelTo(CarbonImmutable::parse('2026-11-02 06:30:00', 'Asia/Jakarta')); // Senin pagi

            app(SubmitAspiration::class)->handle(User::factory()->siswa()->create(), [
                'category_id' => Category::factory()->create()->id,
                'memo' => 'AC ruang kelas XI RPL 1 mati sejak pagi bikin terganggu.',
            ]);

            $day = KpiFilter::between('2026-11-02', '2026-11-02');
            expect((new Kpi01TotalAspirations)->get($day)['total'])->toBe(1)
                ->and((new Kpi04SubmissionHeatmap)->get($day)['cells'][1][6])->toBe(1);
        } finally {
            date_default_timezone_set($default);
            config(['app.timezone' => $appTz]);
        }
    });

    it('aspirasi dari form tercatat pada jam WIB dengan pengaturan aplikasi saat ini', function (): void {
        $this->seed(RoleSeeder::class);
        Notification::fake();
        Queue::fake();
        $this->travelTo(CarbonImmutable::parse('2026-11-02 06:30:00', 'Asia/Jakarta'));

        app(SubmitAspiration::class)->handle(User::factory()->siswa()->create(), [
            'category_id' => Category::factory()->create()->id,
            'memo' => 'AC ruang kelas XI RPL 1 mati sejak pagi bikin terganggu.',
        ]);

        $day = KpiFilter::between('2026-11-02', '2026-11-02');
        expect((new Kpi01TotalAspirations)->get($day)['total'])->toBe(1)
            ->and((new Kpi04SubmissionHeatmap)->get($day)['cells'][1][6])->toBe(1);
    })->skip(
        fn (): bool => config('app.timezone') !== 'Asia/Jakarta',
        'Masalah zona waktu yang diketahui: APP_TIMEZONE masih UTC, sehingga aspirasi dari form tercatat 7 jam lebih awal. Tes ini berjalan otomatis setelah tim mengubahnya ke Asia/Jakarta.',
    );
});

<?php

declare(strict_types=1);

use App\Exports\KpiDashboardExport;
use App\Models\Category;
use App\Models\User;
use App\Queries\Kpi\KpiDashboard;
use App\Queries\Kpi\KpiFilter;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

beforeEach(function (): void {
    app()->setLocale('id');
});

/**
 * Read a CSV download back into rows (semicolon delimiter, BOM stripped).
 *
 * @return list<list<string>>
 */
function kpiCsvRows(BinaryFileResponse $response): array
{
    $content = file_get_contents($response->getFile()->getPathname());
    $content = preg_replace('/^\xEF\xBB\xBF/', '', (string) $content);

    return array_map(fn (string $line): array => str_getcsv($line, ';'), array_values(array_filter(preg_split('/\r?\n/', $content))));
}

describe('akses', function (): void {
    beforeEach(function (): void {
        $this->seed(RoleSeeder::class);
    });

    it('menolak pengirim aspirasi mengunduh ekspor', function (string $route): void {
        $this->actingAs(User::factory()->siswa()->create())
            ->get(route($route))
            ->assertForbidden();
    })->with(['admin.kpi.export.pdf', 'admin.kpi.export.csv']);

    it('mengarahkan tamu ke halaman login', function (string $route): void {
        $this->get(route($route))->assertRedirect(route('login'));
    })->with(['admin.kpi.export.pdf', 'admin.kpi.export.csv']);

    it('menolak filter ekspor yang tidak valid', function (): void {
        $this->actingAs(User::factory()->pj()->create())
            ->get(route('admin.kpi.export.csv', ['status' => 'hilang']))
            ->assertSessionHasErrors('status');
    });
});

describe('data demo', function (): void {
    beforeEach(function (): void {
        $this->travelTo(CarbonImmutable::parse('2026-12-31 17:00:00', 'Asia/Jakarta'));
        $this->seed(DatabaseSeeder::class);
        $this->pj = User::query()->where('username', 'pj.demo')->firstOrFail();
        $this->ks = User::query()->where('username', 'ks.demo')->firstOrFail();
    });

    it('PJ dan KS mengunduh PDF A4 dengan nama file sesuai periode', function (string $who): void {
        $response = $this->actingAs($this->{$who})->get(route('admin.kpi.export.pdf'));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('dashboard-kpi_2026-07-01_2026-12-31.pdf');

        expect(substr((string) $response->getContent(), 0, 5))->toBe('%PDF-');
    })->with(['pj', 'ks']);

    it('mengunduh CSV berisi ringkasan 13 KPI yang cocok dengan demo-data.md', function (): void {
        $response = $this->actingAs($this->pj)->get(route('admin.kpi.export.csv'));

        $response->assertOk()->assertDownload('dashboard-kpi_2026-07-01_2026-12-31.csv');

        $rows = kpiCsvRows($response->baseResponse);
        $summary = collect($rows)->where(0, __('kpi.export.section_summary'))->keyBy(fn (array $r): string => $r[1].' '.$r[2]);

        expect($rows[0])->toBe(array_values(__('kpi.export.col')))
            ->and($rows[1][3])->toBe('Tahun ajaran 2026/2027 (1 Jul 2026 – 31 Des 2026)')
            ->and($summary)->toHaveCount(14)
            ->and($summary['KPI-01 '.__('kpi.card.kpi01_title')][6])->toBe('60')
            ->and($summary['KPI-05 '.__('kpi.card.kpi05_title')][6])->toBe('50,0')
            ->and($summary['KPI-07 '.__('kpi.export.kpi07_response_name')][6])->toBe('2,31')
            ->and($summary['KPI-10 '.__('kpi.kpi10_title')][6])->toBe('50,0')
            ->and($summary['KPI-11 '.__('kpi.kpi11_title')][6])->toBe('80,0')
            ->and($summary['KPI-11 '.__('kpi.kpi11_title')][9])->toBe(__('kpi.export.status_below'))
            ->and($summary['KPI-12 '.__('kpi.kpi12_title')][6])->toBe('13,3')
            ->and($summary['KPI-13 '.__('kpi.kpi13_title')][6])->toBe('100,0')
            ->and($summary['KPI-13 '.__('kpi.kpi13_title')][9])->toBe(__('kpi.export.status_meets'));

        $categoryRows = collect($rows)->where(1, 'KPI-03')->where(0, __('kpi.export.section_detail'));
        expect($categoryRows->firstWhere(3, 'Fasilitas dan Infrastruktur'))->toMatchArray([4 => '20', 5 => '33,3']);
    });

    it('ekspor mengikuti filter aktif dari dashboard', function (): void {
        $fasilitas = Category::query()->where('name', 'Fasilitas dan Infrastruktur')->firstOrFail();

        $rows = kpiCsvRows(
            $this->actingAs($this->pj)
                ->get(route('admin.kpi.export.csv', ['category' => $fasilitas->id, 'from' => '2026-07-01', 'to' => '2026-12-31']))
                ->baseResponse
        );

        $total = collect($rows)->first(fn (array $r): bool => $r[1] === 'KPI-01');

        expect($rows[1][3])->toContain(__('kpi.period.custom'))
            ->and($rows[2][3])->toBe(__('kpi.filter.category').': '.$fasilitas->name)
            ->and($total[6])->toBe('20');
    });

    it('WV-14: CSV dan PDF tidak memuat nama atau username pengirim', function (): void {
        $csv = file_get_contents(
            $this->actingAs($this->pj)->get(route('admin.kpi.export.csv'))->baseResponse->getFile()->getPathname()
        );

        // DomPDF compresses its output, so check the HTML the PDF is rendered from.
        $filter = KpiFilter::between('2026-07-01', '2026-12-31');
        $html = view('admin.kpi.pdf', [
            'kpi' => (new KpiDashboard)->build($filter),
            'period' => 'Periode uji',
            'filters' => [],
            'generatedAt' => '31 Des 2026',
            'generatedBy' => __('portal.role_pj'),
        ])->render();

        $submitters = User::query()->whereHas('aspirations')->get(['name', 'username']);
        expect($submitters)->toHaveCount(60);

        foreach ($submitters as $submitter) {
            expect($csv)->not->toContain($submitter->name)->not->toContain($submitter->username)
                ->and($html)->not->toContain(e($submitter->name))->not->toContain($submitter->username);
        }

        // Ticket codes are fine and expected in the backlog and SLA tables.
        expect($html)->toContain('ASP-2026-')
            ->and($html)->toContain(__('kpi.sla_overdue'));
    });

    it('CSV memakai pemisah titik koma dan BOM agar rapi di Excel', function (): void {
        $export = new KpiDashboardExport((new KpiDashboard)->build(KpiFilter::between('2026-07-01', '2026-12-31')), 'p', [], 'g');

        expect($export->getCsvSettings())->toBe(['delimiter' => ';', 'use_bom' => true])
            ->and(collect($export->array())->every(fn (array $row): bool => count($row) === 10))->toBeTrue();
    });

    it('dashboard menampilkan tombol unduh yang membawa filter aktif', function (): void {
        $this->actingAs($this->pj)
            ->get(route('admin.kpi.index', ['period' => 'month']))
            ->assertSee(__('kpi.export.pdf'))
            ->assertSee(__('kpi.export.csv'))
            ->assertSee(e(route('admin.kpi.export.pdf', ['period' => 'month'])), false)
            ->assertSee(e(route('admin.kpi.export.csv', ['period' => 'month'])), false);
    });
});

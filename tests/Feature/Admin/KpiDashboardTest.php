<?php

declare(strict_types=1);

use App\Enums\Priority;
use App\Models\Aspiration;
use App\Models\Category;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KpiTargetSeeder;
use Database\Seeders\RoleSeeder;

beforeEach(function (): void {
    app()->setLocale('id');
});

describe('akses', function (): void {
    beforeEach(function (): void {
        $this->seed(RoleSeeder::class);
        $this->seed(KpiTargetSeeder::class);
    });

    it('bisa dibuka oleh PJ dan Kepala Sekolah dengan menu Dashboard evaluasi aktif', function (string $role): void {
        $user = User::factory()->{$role}()->create();

        $this->actingAs($user)
            ->get(route('admin.kpi.index'))
            ->assertOk()
            ->assertViewIs('admin.kpi.index')
            ->assertSee(__('kpi.heading'))
            ->assertSee('aria-current="page"', false)
            ->assertSee('id="kpi-chart-data"', false);
    })->with(['pj', 'ks']);

    it('menolak pengirim aspirasi dengan 403', function (string $role): void {
        $this->actingAs(User::factory()->{$role}()->create())
            ->get(route('admin.kpi.index'))
            ->assertForbidden();
    })->with(['siswa', 'ortu', 'guru']);

    it('mengarahkan tamu ke halaman login', function (): void {
        $this->get(route('admin.kpi.index'))->assertRedirect(route('login'));
    });

    it('menampilkan ringkasan kosong tanpa error bila belum ada aspirasi', function (): void {
        $this->actingAs(User::factory()->pj()->create())
            ->get(route('admin.kpi.index'))
            ->assertOk()
            ->assertSee(__('kpi.summary_empty'));
    });

    it('menolak filter yang tidak valid', function (array $query, string $field): void {
        $this->actingAs(User::factory()->pj()->create())
            ->get(route('admin.kpi.index', $query))
            ->assertSessionHasErrors($field);
    })->with([
        'periode tidak dikenal' => [['period' => 'kemarin'], 'period'],
        'kategori tidak ada' => [['category' => 9999], 'category'],
        'sentimen tidak dikenal' => [['sentiment' => 'marah'], 'sentiment'],
        'rentang terbalik' => [['from' => '2026-12-31', 'to' => '2026-07-01'], 'to'],
        'bulan salah format' => [['month' => '2026/11'], 'month'],
    ]);
});

describe('data demo', function (): void {
    beforeEach(function (): void {
        $this->travelTo(CarbonImmutable::parse('2026-12-31 17:00:00', 'Asia/Jakarta'));
        $this->seed(DatabaseSeeder::class);
        $this->pj = User::query()->where('username', 'pj.demo')->firstOrFail();
    });

    it('menampilkan ringkasan kondisi tahun ajaran berjalan sesuai demo-data.md', function (): void {
        $response = $this->actingAs($this->pj)->get(route('admin.kpi.index'));

        $response->assertOk()
            ->assertSee('Dari 60 aspirasi, 30 (50,0%) sudah selesai, 10 sedang ditindaklanjuti, 12 menunggu verifikasi, dan 8 ditolak.')
            ->assertSee('Tahun ajaran 2026/2027')
            ->assertSee('80,0')   // KPI-11
            ->assertSee('13,3')   // KPI-12
            ->assertSee('2,31');  // KPI-07 respons awal

        $kpi = $response->viewData('kpi');
        expect($kpi['kpi01']['total'])->toBe(60)
            ->and($kpi['filter']->from->toDateString())->toBe('2026-07-01')
            ->and($kpi['filter']->to->toDateString())->toBe('2026-12-31');
    });

    it('WV-12: tiket Tinggi yang lewat SLA ditandai "Lewat SLA" di backlog tertua', function (): void {
        $response = $this->actingAs($this->pj)->get(route('admin.kpi.index'));

        $overdue = collect($response->viewData('kpi')['kpi09']['oldest'])->where('is_overdue', true);

        expect($overdue)->not->toBeEmpty()
            ->and($overdue->every(fn (array $item): bool => $item['priority'] === Priority::Tinggi))->toBeTrue();

        $response->assertSee(__('kpi.sla_overdue'));
        foreach ($overdue as $item) {
            $response->assertSee($item['ticket_code']);
        }
    });

    it('WV-14: nama dan username pengirim tidak tampil di dashboard', function (): void {
        $response = $this->actingAs($this->pj)->get(route('admin.kpi.index'));
        $response->assertOk();

        $html = $response->getContent();
        $submitters = User::query()->whereHas('aspirations')->get(['name', 'username']);

        expect($submitters)->toHaveCount(60);
        foreach ($submitters as $submitter) {
            expect($html)->not->toContain(e($submitter->name))
                ->and($html)->not->toContain($submitter->username);
        }
    });

    it('filter kategori dari URL menyaring seluruh dashboard', function (): void {
        $fasilitas = Category::query()->where('name', 'Fasilitas dan Infrastruktur')->firstOrFail();

        $response = $this->actingAs($this->pj)->get(route('admin.kpi.index', ['category' => $fasilitas->id]));

        $kpi = $response->viewData('kpi');
        expect($kpi['kpi01']['total'])->toBe(20)
            ->and($kpi['kpi10']['total'])->toBe(20)
            ->and($kpi['kpi03']['items'])->toHaveCount(1);

        $response->assertSee(__('kpi.filter.active_category', ['name' => $fasilitas->name]));
    });

    it('preset dan pilihan periode mengatur rentang tanggal tanpa melewati hari ini', function (array $query, string $from, string $to): void {
        $kpi = $this->actingAs($this->pj)->get(route('admin.kpi.index', $query))->viewData('kpi');

        expect($kpi['filter']->from->toDateString())->toBe($from)
            ->and($kpi['filter']->to->toDateString())->toBe($to);
    })->with([
        'hari ini' => [['period' => 'today'], '2026-12-31', '2026-12-31'],
        'minggu ini' => [['period' => 'week'], '2026-12-28', '2026-12-31'],
        'bulan ini' => [['period' => 'month'], '2026-12-01', '2026-12-31'],
        'pilih bulan' => [['month' => '2026-10'], '2026-10-01', '2026-10-31'],
        'semester ganjil' => [['semester' => 'ganjil'], '2026-07-01', '2026-12-31'],
        'semester genap belum berjalan' => [['semester' => 'genap'], '2026-12-31', '2026-12-31'],
        'rentang tanggal' => [['from' => '2026-10-01', 'to' => '2026-12-31'], '2026-10-01', '2026-12-31'],
    ]);

    it('rentang Oktober–Desember menghitung 32 aspirasi', function (): void {
        $kpi = $this->actingAs($this->pj)
            ->get(route('admin.kpi.index', ['from' => '2026-10-01', 'to' => '2026-12-31']))
            ->viewData('kpi');

        expect($kpi['kpi01']['total'])->toBe(32);
    });

    it('mengirim data grafik dan tautan klik kategori ke Chart.js', function (): void {
        $response = $this->actingAs($this->pj)->get(route('admin.kpi.index'));

        preg_match('/<script type="application\/json" id="kpi-chart-data">(.*?)<\/script>/s', $response->getContent(), $match);
        $charts = json_decode($match[1] ?? '', true);

        expect($charts)->toBeArray()
            ->and($charts['kpi02']['counts'])->toBe([6, 12, 10, 12, 12, 8])
            ->and($charts['kpi02']['labels'])->toBe(['Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'])
            ->and($charts['kpi05']['counts'])->toBe([30, 20, 10])
            ->and($charts['kpi11']['rate'])->toEqual(80.0)
            ->and($charts['kpi03']['urls'])->toHaveCount(6)
            ->and($charts['kpi03']['urls'][0])->toContain('category=');
    });
});

it('menandai backlog yang tinggal 1 hari kerja sebagai Mendekati SLA', function (): void {
    $this->seed(RoleSeeder::class);
    $this->travelTo(CarbonImmutable::parse('2026-11-30 10:00:00', 'Asia/Jakarta')); // Senin

    $aspiration = Aspiration::factory()->inProgress()->tinggi()->create();
    $aspiration->created_at = CarbonImmutable::parse('2026-11-25 09:00', 'Asia/Jakarta');
    $aspiration->sla_due_at = CarbonImmutable::parse('2026-12-01 15:00', 'Asia/Jakarta'); // Selasa
    $aspiration->save();

    $this->actingAs(User::factory()->ks()->create())
        ->get(route('admin.kpi.index'))
        ->assertOk()
        ->assertSee($aspiration->ticket_code)
        ->assertSee(__('kpi.sla_near'))
        ->assertDontSee(__('kpi.sla_overdue'));
});

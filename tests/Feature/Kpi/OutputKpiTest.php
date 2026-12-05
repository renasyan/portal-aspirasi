<?php

declare(strict_types=1);

use App\Enums\AspirationStatus;
use App\Enums\RejectionReason;
use App\Models\Aspiration;
use App\Models\Category;
use App\Queries\Kpi\Kpi10ResolutionRate;
use App\Queries\Kpi\Kpi11SlaAchievement;
use App\Queries\Kpi\Kpi12RejectionRate;
use App\Queries\Kpi\Kpi13ResolvedWithEvidence;
use App\Queries\Kpi\KpiFilter;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KpiTargetSeeder;

/**
 * @param  array<string, mixed>  $attributes
 */
function outputAspiration(string $submittedAt, callable $state, array $attributes = []): Aspiration
{
    $aspiration = $state(Aspiration::factory())->create($attributes);
    $aspiration->created_at = CarbonImmutable::parse($submittedAt, 'Asia/Jakarta');
    $aspiration->save();

    return $aspiration;
}

function kpiWib(string $moment): CarbonImmutable
{
    return CarbonImmutable::parse($moment, 'Asia/Jakarta');
}

describe('data demo (demo-data.md)', function (): void {
    beforeEach(function (): void {
        $this->travelTo(kpiWib('2026-12-31 17:00:00'));
        $this->seed(DatabaseSeeder::class);
        $this->semester = KpiFilter::between('2026-07-01', '2026-12-31');
    });

    it('KPI-10 menghitung rasio penyelesaian 50,0% (30/60) dan corong per tahap status', function (): void {
        $kpi = (new Kpi10ResolutionRate)->get($this->semester);

        expect($kpi['total'])->toBe(60)
            ->and($kpi['resolved'])->toBe(30)
            ->and($kpi['rate'])->toBe(50.0)
            ->and($kpi['by_status'])->toBe([
                AspirationStatus::Pending->value => 12,
                AspirationStatus::Approved->value => 4,
                AspirationStatus::Rejected->value => 8,
                AspirationStatus::InProgress->value => 6,
                AspirationStatus::Resolved->value => 30,
            ])
            ->and(array_map(fn (array $s): array => [$s['stage'], $s['count'], $s['percent']], $kpi['funnel']))->toBe([
                ['masuk', 60, 100.0],
                ['divalidasi', 40, 66.7],
                ['diproses', 36, 60.0],
                ['selesai', 30, 50.0],
            ]);
    });

    it('KPI-11 menghitung ketercapaian SLA 80,0% (24/30) di bawah target 85%', function (): void {
        $kpi = (new Kpi11SlaAchievement)->get($this->semester);

        expect($kpi['resolved'])->toBe(30)
            ->and($kpi['on_time'])->toBe(24)
            ->and($kpi['late'])->toBe(6)
            ->and($kpi['rate'])->toBe(80.0)
            ->and($kpi['target'])->toBe(85.0)
            ->and($kpi['meets_target'])->toBeFalse()
            ->and(array_sum(array_column($kpi['by_category'], 'resolved')))->toBe(30)
            ->and(array_sum(array_column($kpi['by_category'], 'on_time')))->toBe(24)
            ->and($kpi['items'])->toHaveCount(30);

        // Tabel SLA: 6 yang terlambat tampil paling atas
        $late = array_slice($kpi['items'], 0, 6);
        expect(collect($late)->every(fn (array $item): bool => ! $item['on_time'] && $item['late_working_days'] >= 0))->toBeTrue()
            ->and(collect(array_slice($kpi['items'], 6))->every(fn (array $item): bool => $item['on_time']))->toBeTrue();

        foreach ($kpi['items'] as $item) {
            expect(array_keys($item))->not->toContain('user_id', 'name', 'username', 'user');
        }
    });

    it('KPI-12 menghitung rasio penolakan 13,3% (8/60) per 5 alasan resmi', function (): void {
        $kpi = (new Kpi12RejectionRate)->get($this->semester);

        expect($kpi['total'])->toBe(60)
            ->and($kpi['rejected'])->toBe(8)
            ->and($kpi['rate'])->toBe(13.3)
            ->and($kpi['by_reason'])->toHaveCount(5)
            ->and(array_map(fn (array $r): array => [$r['reason'], $r['count'], $r['percent']], $kpi['by_reason']))->toBe([
                [RejectionReason::LuarWewenang, 3, 37.5],
                [RejectionReason::Duplikat, 3, 37.5],
                [RejectionReason::TidakJelas, 2, 25.0],
                [RejectionReason::TidakRelevan, 0, 0.0],
                [RejectionReason::TidakPantas, 0, 0.0],
            ])
            ->and($kpi['by_reason'][0]['label'])->toBe(RejectionReason::LuarWewenang->label())
            ->and($kpi['top_reason'])->toBe(RejectionReason::LuarWewenang);
    });

    it('KPI-13 menghitung selesai berbukti 100% (30/30) memenuhi target 95%', function (): void {
        $kpi = (new Kpi13ResolvedWithEvidence)->get($this->semester);

        expect($kpi)->toBe([
            'resolved' => 30,
            'with_evidence' => 30,
            'without_evidence' => 0,
            'rate' => 100.0,
            'target' => 95.0,
            'meets_target' => true,
        ]);
    });

    it('filter kategori menyaring KPI kelompok D', function (): void {
        $fasilitas = Category::query()->where('name', 'Fasilitas dan Infrastruktur')->value('id');
        $filter = $this->semester->withCategory($fasilitas);

        $kpi10 = (new Kpi10ResolutionRate)->get($filter);
        $kpi11 = (new Kpi11SlaAchievement)->get($filter);

        expect($kpi10['total'])->toBe(20)
            ->and($kpi11['by_category'])->toHaveCount(1)
            ->and($kpi11['by_category'][0]['name'])->toBe('Fasilitas dan Infrastruktur')
            ->and($kpi11['resolved'])->toBe($kpi11['by_category'][0]['resolved']);
    });
});

describe('data terkontrol', function (): void {
    beforeEach(function (): void {
        $this->seed(KpiTargetSeeder::class);
        $this->november = KpiFilter::between('2026-11-01', '2026-11-30');
    });

    it('KPI-11 menghitung keterlambatan dalam hari kerja dan per kategori', function (): void {
        $category = Category::factory()->create(['name' => 'Kategori Uji']);

        $onTime = outputAspiration('2026-11-02 09:00', fn ($f) => $f->resolved(), [
            'category_id' => $category->id,
            'sla_due_at' => kpiWib('2026-11-10 09:00'),
            'resolved_at' => kpiWib('2026-11-09 15:00'),
        ]);
        $late = outputAspiration('2026-11-02 09:00', fn ($f) => $f->resolved(), [
            'category_id' => $category->id,
            'sla_due_at' => kpiWib('2026-11-05 09:00'), // Kamis
            'resolved_at' => kpiWib('2026-11-10 09:00'), // Selasa berikutnya = 3 hari kerja terlambat
        ]);
        $noDueDate = outputAspiration('2026-11-03 09:00', fn ($f) => $f->resolved(), [
            'sla_due_at' => null,
            'resolved_at' => kpiWib('2026-11-06 09:00'),
        ]);
        outputAspiration('2026-11-03 09:00', fn ($f) => $f->inProgress());

        $kpi = (new Kpi11SlaAchievement)->get($this->november);

        expect($kpi['resolved'])->toBe(3)
            ->and($kpi['on_time'])->toBe(1)
            ->and($kpi['rate'])->toBe(33.3)
            ->and($kpi['meets_target'])->toBeFalse()
            ->and($kpi['items'][0]['ticket_code'])->toBe($late->ticket_code)
            ->and($kpi['items'][0]['late_working_days'])->toBe(3)
            ->and($kpi['items'][1]['ticket_code'])->toBe($noDueDate->ticket_code)
            ->and($kpi['items'][1]['on_time'])->toBeFalse()
            ->and($kpi['items'][2]['ticket_code'])->toBe($onTime->ticket_code);

        $test = collect($kpi['by_category'])->firstWhere('name', 'Kategori Uji');
        expect($test['resolved'])->toBe(2)
            ->and($test['on_time'])->toBe(1)
            ->and($test['rate'])->toBe(50.0)
            ->and($test['meets_target'])->toBeFalse();
    });

    it('KPI-13 turun di bawah target 95% bila ada aspirasi selesai tanpa bukti', function (): void {
        outputAspiration('2026-11-02 09:00', fn ($f) => $f->resolved()->withResolutionEvidence());
        outputAspiration('2026-11-02 09:00', fn ($f) => $f->resolved());

        $kpi = (new Kpi13ResolvedWithEvidence)->get($this->november);

        expect($kpi['resolved'])->toBe(2)
            ->and($kpi['with_evidence'])->toBe(1)
            ->and($kpi['without_evidence'])->toBe(1)
            ->and($kpi['rate'])->toBe(50.0)
            ->and($kpi['meets_target'])->toBeFalse();
    });

    it('KPI-10 dan KPI-12 menghitung aspirasi ditolak di luar corong penyelesaian', function (): void {
        outputAspiration('2026-11-02 09:00', fn ($f) => $f->resolved());
        outputAspiration('2026-11-02 09:00', fn ($f) => $f->approved());
        outputAspiration('2026-11-02 09:00', fn ($f) => $f->rejected(RejectionReason::TidakPantas));
        outputAspiration('2026-11-02 09:00', fn ($f) => $f->pending());

        $kpi10 = (new Kpi10ResolutionRate)->get($this->november);
        $kpi12 = (new Kpi12RejectionRate)->get($this->november);

        expect(array_column($kpi10['funnel'], 'count'))->toBe([4, 2, 1, 1])
            ->and($kpi10['rate'])->toBe(25.0)
            ->and($kpi12['rejected'])->toBe(1)
            ->and($kpi12['rate'])->toBe(25.0)
            ->and($kpi12['top_reason'])->toBe(RejectionReason::TidakPantas);
    });

    it('KPI-10 sampai KPI-13 tetap aman tanpa data', function (): void {
        $kpi10 = (new Kpi10ResolutionRate)->get($this->november);
        $kpi11 = (new Kpi11SlaAchievement)->get($this->november);
        $kpi12 = (new Kpi12RejectionRate)->get($this->november);
        $kpi13 = (new Kpi13ResolvedWithEvidence)->get($this->november);

        expect($kpi10['rate'])->toBe(0.0)
            ->and($kpi11['rate'])->toBe(0.0)
            ->and($kpi11['meets_target'])->toBeNull()
            ->and($kpi11['items'])->toBe([])
            ->and($kpi12['top_reason'])->toBeNull()
            ->and($kpi13['rate'])->toBe(0.0)
            ->and($kpi13['meets_target'])->toBeNull();
    });
});

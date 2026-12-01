<?php

declare(strict_types=1);

use App\Enums\Priority;
use App\Enums\RejectionReason;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Holiday;
use App\Models\KpiTarget;
use App\Models\SlaPolicy;
use App\Support\WorkingDays;
use Carbon\CarbonImmutable;
use Database\Seeders\CategorySeeder;
use Database\Seeders\HolidaySeeder;
use Database\Seeders\KpiTargetSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SlaPolicySeeder;
use Spatie\Permission\Models\Role as SpatieRole;

it('menjalankan RoleSeeder dengan 5 peran domain secara idempoten', function (): void {
    $this->seed(RoleSeeder::class);
    $this->seed(RoleSeeder::class);

    $roleNames = SpatieRole::query()->orderBy('name')->pluck('name')->all();
    $expected = collect(Role::cases())->map(fn (Role $role): string => $role->value)->sort()->values()->all();

    expect($roleNames)->toBe($expected);
});

it('menjalankan CategorySeeder dengan pemetaan peran 6/4/2 secara idempoten', function (): void {
    $this->seed(CategorySeeder::class);
    $this->seed(CategorySeeder::class);

    expect(Category::query()->active()->count())->toBe(6);

    $forSiswa = Category::query()->active()->forRole(Role::Siswa)->pluck('name')->all();
    $forOrtu = Category::query()->active()->forRole(Role::Ortu)->pluck('name')->all();
    $forGuru = Category::query()->active()->forRole(Role::Guru)->pluck('name')->all();

    expect($forSiswa)->toHaveCount(6)
        ->and($forOrtu)->toHaveCount(4)
        ->and($forOrtu)->not->toContain('Kesiswaan dan Kedisiplinan', 'Lingkungan dan Kebersihan')
        ->and($forGuru)->toEqualCanonicalizing([
            'Akademik dan Pembelajaran',
            'Fasilitas dan Infrastruktur',
        ]);
});

it('menjalankan SlaPolicySeeder dengan kebijakan default 3/7/14 hari kerja', function (): void {
    $this->seed(SlaPolicySeeder::class);
    $this->seed(SlaPolicySeeder::class);

    expect(SlaPolicy::query()->count())->toBe(3)
        ->and(SlaPolicy::daysFor(Priority::Tinggi))->toBe(3)
        ->and(SlaPolicy::daysFor(Priority::Sedang))->toBe(7)
        ->and(SlaPolicy::daysFor(Priority::Rendah))->toBe(14);
});

it('menjalankan KpiTargetSeeder sesuai SOP Tabel 7.4 dan DECISIONS D-07 untuk 13 KPI dashboard', function (): void {
    $this->seed(KpiTargetSeeder::class);
    $this->seed(KpiTargetSeeder::class);

    expect(KpiTarget::query()->count())->toBe(13);

    $kpi07 = KpiTarget::query()->where('kpi_code', 'KPI-07')->firstOrFail();
    $kpi11 = KpiTarget::query()->where('kpi_code', 'KPI-11')->firstOrFail();
    $kpi13 = KpiTarget::query()->where('kpi_code', 'KPI-13')->firstOrFail();
    $monitoringCount = KpiTarget::query()->whereNull('target_value')->count();

    expect($kpi07->target_value)->toBe(3.0)
        ->and($kpi07->unit)->toBe('hari_kerja')
        ->and($kpi11->target_value)->toBe(85.0)
        ->and($kpi11->unit)->toBe('persen')
        ->and($kpi13->target_value)->toBe(95.0)
        ->and($kpi13->unit)->toBe('persen')
        ->and($monitoringCount)->toBe(10);
});

it('memiliki 5 label alasan penolakan yang selaras dengan SOP Subbab 4.3 Tabel 4.2', function (): void {
    expect(RejectionReason::TidakRelevan->label())->toBe('Tidak relevan')
        ->and(RejectionReason::TidakJelas->label())->toBe('Uraian tidak jelas')
        ->and(RejectionReason::TidakPantas->label())->toBe('Tidak pantas atau spam')
        ->and(RejectionReason::Duplikat->label())->toBe('Duplikat')
        ->and(RejectionReason::LuarWewenang->label())->toBe('Di luar wewenang sekolah');
});

it('menjalankan HolidaySeeder 2026 SKB 3 Menteri secara idempoten dan terbaca oleh WorkingDays', function (): void {
    $this->seed(HolidaySeeder::class);
    $this->seed(HolidaySeeder::class);

    expect(Holiday::query()->count())->toBe(25)
        ->and(WorkingDays::isWorkingDay(CarbonImmutable::parse('2026-08-17', 'Asia/Jakarta')))->toBeFalse()
        ->and(WorkingDays::isWorkingDay(CarbonImmutable::parse('2026-08-25', 'Asia/Jakarta')))->toBeFalse()
        ->and(WorkingDays::isWorkingDay(CarbonImmutable::parse('2026-12-24', 'Asia/Jakarta')))->toBeFalse()
        ->and(WorkingDays::isWorkingDay(CarbonImmutable::parse('2026-12-25', 'Asia/Jakarta')))->toBeFalse()
        ->and(WorkingDays::isWorkingDay(CarbonImmutable::parse('2026-12-28', 'Asia/Jakarta')))->toBeTrue();
});

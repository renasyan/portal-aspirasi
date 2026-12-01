<?php

declare(strict_types=1);

use App\Models\Holiday;
use App\Support\WorkingDays;
use Carbon\CarbonImmutable;

it('mengenali hari kerja Senin sampai Jumat dan menolak akhir pekan serta hari libur', function (): void {
    Holiday::factory()->create([
        'date' => '2026-08-17',
        'description' => 'Hari Kemerdekaan RI',
    ]);

    expect(WorkingDays::isWorkingDay(CarbonImmutable::parse('2026-08-14', 'Asia/Jakarta')))->toBeTrue()
        ->and(WorkingDays::isWorkingDay(CarbonImmutable::parse('2026-08-15', 'Asia/Jakarta')))->toBeFalse()
        ->and(WorkingDays::isWorkingDay(CarbonImmutable::parse('2026-08-16', 'Asia/Jakarta')))->toBeFalse()
        ->and(WorkingDays::isWorkingDay(CarbonImmutable::parse('2026-08-17', 'Asia/Jakarta')))->toBeFalse()
        ->and(WorkingDays::isWorkingDay(CarbonImmutable::parse('2026-08-18', 'Asia/Jakarta')))->toBeTrue();
});

it('melompati akhir pekan saat menambah hari kerja dan mempertahankan jam', function (): void {
    // Kamis 6 Agustus 2026 pukul 10:30 WIB + 3 hari kerja => Selasa 11 Agustus 2026 10:30 WIB
    $start = CarbonImmutable::parse('2026-08-06 10:30:00', 'Asia/Jakarta');

    $due = WorkingDays::addWorkingDays($start, 3);

    expect($due->format('Y-m-d H:i:s'))->toBe('2026-08-11 10:30:00')
        ->and($due->timezoneName)->toBe('Asia/Jakarta');
});

it('melompati hari libur nasional dan cuti bersama berurutan saat menambah hari kerja', function (): void {
    // Jumat 14 Agustus 2026 + 3 hari kerja, dengan Senin 17 & Selasa 18 libur => Jumat 21 Agustus 2026
    Holiday::factory()->create(['date' => '2026-08-17', 'description' => 'HUT RI']);
    Holiday::factory()->create(['date' => '2026-08-18', 'description' => 'Cuti Bersama']);
    // Libur yang jatuh di hari Minggu tidak boleh menggandakan lompatan
    Holiday::factory()->create(['date' => '2026-08-16', 'description' => 'Libur Akhir Pekan']);

    $start = CarbonImmutable::parse('2026-08-14 14:15:00', 'Asia/Jakarta');

    $due = WorkingDays::addWorkingDays($start, 3);

    expect($due->format('Y-m-d H:i:s'))->toBe('2026-08-21 14:15:00');
});

it('mengembalikan waktu semula ketika menambah nol hari kerja dan menolak nilai negatif', function (): void {
    $start = CarbonImmutable::parse('2026-08-14 09:00:00', 'Asia/Jakarta');

    expect(WorkingDays::addWorkingDays($start, 0)->format('Y-m-d H:i:s'))
        ->toBe('2026-08-14 09:00:00');

    expect(fn () => WorkingDays::addWorkingDays($start, -1))
        ->toThrow(InvalidArgumentException::class);
});

it('menghitung selisih hari kerja lintas akhir pekan, hari libur, dan arah negatif', function (): void {
    Holiday::factory()->create(['date' => '2026-08-17', 'description' => 'HUT RI']);

    $friday = CarbonImmutable::parse('2026-08-14 09:00:00', 'Asia/Jakarta');
    $thursday = CarbonImmutable::parse('2026-08-20 16:00:00', 'Asia/Jakarta');

    // 15 Sab, 16 Min, 17 Libur => hari kerja: 18 (1), 19 (2), 20 (3)
    expect(WorkingDays::workingDaysBetween($friday, $thursday))->toBe(3)
        ->and(WorkingDays::workingDaysBetween($thursday, $friday))->toBe(-3)
        ->and(WorkingDays::workingDaysBetween($friday, $friday))->toBe(0);
});

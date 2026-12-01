<?php

declare(strict_types=1);

use App\Models\Aspiration;
use App\Support\TicketCode;
use Carbon\CarbonImmutable;

it('menghasilkan kode tiket berurutan dalam format ASP-YYYY-NNNNN', function (): void {
    $date = CarbonImmutable::parse('2026-08-10 09:00:00', 'Asia/Jakarta');

    $first = TicketCode::generate($date);
    expect($first)->toBe('ASP-2026-00001');

    Aspiration::factory()->create(['ticket_code' => $first]);

    $second = TicketCode::generate($date);
    expect($second)->toBe('ASP-2026-00002');
});

it('melanjutkan nomor urut dari tiket tertinggi di tahun berjalan', function (): void {
    Aspiration::factory()->create(['ticket_code' => 'ASP-2026-00041']);

    $next = TicketCode::nextForYear(2026);

    expect($next)->toBe('ASP-2026-00042');
});

it('mereset nomor urut tiket saat berganti tahun', function (): void {
    Aspiration::factory()->create(['ticket_code' => 'ASP-2026-00099']);

    $nextYearCode = TicketCode::generate(
        CarbonImmutable::parse('2027-01-02 08:00:00', 'Asia/Jakarta')
    );

    expect($nextYearCode)->toBe('ASP-2027-00001');
});

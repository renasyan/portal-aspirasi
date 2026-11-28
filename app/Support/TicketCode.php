<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Aspiration;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class TicketCode
{
    public static function generate(?CarbonInterface $date = null): string
    {
        $timezone = (string) config('aspirasi.timezone', 'Asia/Jakarta');
        $year = CarbonImmutable::instance($date ?? now())->setTimezone($timezone)->year;

        return self::nextForYear($year);
    }

    public static function nextForYear(int $year): string
    {
        $prefix = (string) config('aspirasi.ticket.prefix', 'ASP');
        $pad = (int) config('aspirasi.ticket.pad', 5);
        $yearPrefix = sprintf('%s-%d-', $prefix, $year);

        return DB::transaction(function () use ($yearPrefix, $pad): string {
            $latestCode = Aspiration::query()
                ->where('ticket_code', 'like', $yearPrefix.'%')
                ->orderByDesc('ticket_code')
                ->lockForUpdate()
                ->value('ticket_code');

            $lastSequence = is_string($latestCode)
                ? (int) substr($latestCode, strlen($yearPrefix))
                : 0;

            return sprintf('%s%0'.$pad.'d', $yearPrefix, $lastSequence + 1);
        });
    }
}

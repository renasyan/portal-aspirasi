<?php

declare(strict_types=1);

namespace App\Enums;

enum Priority: string
{
    case Tinggi = 'tinggi';
    case Sedang = 'sedang';
    case Rendah = 'rendah';

    /** Default SLA (hari kerja). Nilai aktif dibaca dari tabel sla_policies. */
    public function defaultSlaDays(): int
    {
        return config("aspirasi.sla.resolution_days.{$this->value}");
    }
}

<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Status aktivasi akun (SOP langkah 1–4, PRD Manajemen akun, DECISIONS D-11).
 * belum_aktif → (pengguna reset password) → menunggu_aktivasi → (PJ menekan "Aktifkan") → aktif
 */
enum ActivationStatus: string
{
    case BelumAktif = 'belum_aktif';
    case MenungguAktivasi = 'menunggu_aktivasi';
    case Aktif = 'aktif';

    public function label(): string
    {
        return match ($this) {
            self::BelumAktif => 'Belum Aktif',
            self::MenungguAktivasi => 'Menunggu Aktivasi',
            self::Aktif => 'Aktif',
        };
    }

    public function canLogin(): bool
    {
        return $this === self::Aktif;
    }
}

<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Status aktivasi akun (registrasi mandiri, DECISIONS D-11 revisi 2026-12-18).
 * belum_aktif → (pengguna registrasi, klik tautan email, atur kata sandi) → aktif
 */
enum ActivationStatus: string
{
    case BelumAktif = 'belum_aktif';
    case Aktif = 'aktif';

    public function label(): string
    {
        return match ($this) {
            self::BelumAktif => 'Belum Aktif',
            self::Aktif => 'Aktif',
        };
    }

    public function canLogin(): bool
    {
        return $this === self::Aktif;
    }
}

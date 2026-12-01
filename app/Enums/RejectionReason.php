<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Kode alasan penolakan (DECISIONS D-14 SELARAS), sesuai kriteria kelayakan SOP Subbab 4.3 Tabel 4.2.
 * Dipakai KPI-12 "jumlah per alasan penolakan". Catatan singkat tetap wajib diisi KS.
 */
enum RejectionReason: string
{
    case LuarWewenang = 'luar_wewenang';
    case TidakRelevan = 'tidak_relevan';
    case Duplikat = 'duplikat';
    case TidakJelas = 'tidak_jelas';
    case TidakPantas = 'tidak_pantas';

    public function label(): string
    {
        return match ($this) {
            self::LuarWewenang => 'Di luar wewenang sekolah',
            self::TidakRelevan => 'Tidak relevan',
            self::Duplikat => 'Duplikat',
            self::TidakJelas => 'Uraian tidak jelas',
            self::TidakPantas => 'Tidak pantas atau spam',
        };
    }
}

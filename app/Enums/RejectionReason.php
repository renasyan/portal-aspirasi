<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Kode alasan penolakan (DECISIONS D-14), diturunkan dari kriteria validasi SOP 4.2.
 * Dipakai KPI-12 "jumlah per alasan penolakan". Catatan bebas tetap wajib diisi KS.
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
            self::TidakRelevan => 'Tidak terkait KBM, fasilitas, atau layanan sekolah',
            self::Duplikat => 'Pengaduan berulang/duplikat',
            self::TidakJelas => 'Uraian tidak jelas',
            self::TidakPantas => 'Spam atau mengandung kata tidak pantas',
        };
    }
}

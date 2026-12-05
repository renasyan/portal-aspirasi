<?php

declare(strict_types=1);

namespace App\Enums;

enum Role: string
{
    case Siswa = 'siswa';
    case Ortu = 'ortu';
    case Guru = 'guru';
    case Pj = 'pj';
    case Ks = 'ks';

    /** @return list<string> */
    public static function submitterValues(): array
    {
        return [
            self::Siswa->value,
            self::Ortu->value,
            self::Guru->value,
        ];
    }

    public function label(): string
    {
        return match ($this) {
            self::Siswa => 'Siswa',
            self::Ortu => 'Orang tua',
            self::Guru => 'Guru',
            self::Pj => 'Penanggung jawab',
            self::Ks => 'Kepala sekolah',
        };
    }

    public function isSubmitter(): bool
    {
        return in_array($this, [self::Siswa, self::Ortu, self::Guru], true);
    }

    public function isAdmin(): bool
    {
        return ! $this->isSubmitter();
    }

    public function homeRoute(): string
    {
        return $this->isSubmitter() ? 'pengirim.home' : 'admin.beranda';
    }

    /** Prefix username: 001+NISN, 002+NISN, NIP. */
    public function usernamePrefix(): ?string
    {
        return match ($this) {
            self::Siswa => '001',
            self::Ortu => '002',
            default => null,
        };
    }
}

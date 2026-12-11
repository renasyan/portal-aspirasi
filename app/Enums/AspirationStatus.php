<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Status tiket aspirasi (PRD v2.3 Bab 6). Satu-satunya sumber aturan transisi.
 */
enum AspirationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';

    /** @return list<self> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Pending => [self::Approved, self::Rejected],
            self::Approved => [self::InProgress],
            self::InProgress => [self::Resolved],
            self::Rejected, self::Resolved => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedNext() === [];
    }

    /** Label operasional SOP 7.1, seragam untuk pengirim dan admin. */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Diterima',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::InProgress => 'Sedang Diproses',
            self::Resolved => 'Selesai Dieksekusi',
        };
    }

    /**
     * Grup filter di POV Pengirim (PRD Bab 6, DECISIONS D-10):
     * Menunggu / Diproses / Selesai. Rejected masuk "selesai" dengan badge "Ditolak".
     */
    public function submitterGroup(): string
    {
        return match ($this) {
            self::Pending => 'menunggu',
            self::Approved, self::InProgress => 'diproses',
            self::Resolved, self::Rejected => 'selesai',
        };
    }

    /**
     * Resolve status values belonging to a submitter filter group (D-10).
     *
     * @return list<string>|null
     */
    public static function valuesForSubmitterGroup(string $group): ?array
    {
        return match ($group) {
            'menunggu' => [self::Pending->value],
            'diproses' => [self::Approved->value, self::InProgress->value],
            'selesai' => [self::Resolved->value, self::Rejected->value],
            default => null,
        };
    }

    /** Badge di POV Pengirim memakai label SOP yang sama dengan admin (D-10). */
    public function submitterLabel(): string
    {
        return $this->label();
    }

    /** Istilah KPI: Menunggu Verifikasi / Sedang Ditindaklanjuti. */
    public function isBacklog(): bool
    {
        return in_array($this, [self::Pending, self::Approved, self::InProgress], true);
    }
}

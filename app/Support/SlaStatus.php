<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\AspirationStatus;
use App\Models\Aspiration;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final readonly class SlaStatus
{
    public function __construct(
        public string $state,
        public string $label,
        public ?CarbonImmutable $dueAt = null,
        public ?int $remainingWorkingDays = null,
        public int $urgencySeconds = PHP_INT_MAX,
    ) {}

    public static function for(Aspiration $aspiration, ?CarbonInterface $now = null): self
    {
        $timezone = (string) config('aspirasi.timezone', 'Asia/Jakarta');
        $reference = ($now !== null ? CarbonImmutable::instance($now) : now()->toImmutable())
            ->setTimezone($timezone);

        if ($aspiration->status === AspirationStatus::Rejected) {
            return new self(
                state: 'none',
                label: '—',
            );
        }

        if ($aspiration->status === AspirationStatus::Resolved) {
            if ($aspiration->sla_due_at === null || $aspiration->resolved_at === null) {
                return new self(
                    state: 'on_time',
                    label: __('admin.sla_on_time'),
                );
            }

            $due = CarbonImmutable::instance($aspiration->sla_due_at)->setTimezone($timezone);
            $resolved = CarbonImmutable::instance($aspiration->resolved_at)->setTimezone($timezone);

            if ($resolved->lessThanOrEqualTo($due)) {
                return new self(
                    state: 'on_time',
                    label: __('admin.sla_on_time'),
                    dueAt: $due,
                );
            }

            return new self(
                state: 'late',
                label: __('admin.sla_overdue'),
                dueAt: $due,
            );
        }

        $dueAt = self::resolveDueAt($aspiration, $timezone);

        if ($dueAt === null) {
            return new self(
                state: 'none',
                label: '—',
            );
        }

        $urgencySeconds = (int) $reference->diffInSeconds($dueAt, false);

        if ($reference->greaterThan($dueAt)) {
            $daysLate = max(0, WorkingDays::workingDaysBetween($dueAt, $reference));

            return new self(
                state: 'overdue',
                label: $daysLate > 0
                    ? __('admin.sla_overdue_days', ['days' => $daysLate])
                    : __('admin.sla_overdue'),
                dueAt: $dueAt,
                remainingWorkingDays: -$daysLate,
                urgencySeconds: $urgencySeconds,
            );
        }

        $daysLeft = max(0, WorkingDays::workingDaysBetween($reference, $dueAt));

        if ($daysLeft <= 1) {
            if ($daysLeft === 0) {
                $hoursLeft = max(1, (int) ceil($reference->diffInMinutes($dueAt) / 60));
                $label = __('admin.sla_remaining_hours', ['hours' => $hoursLeft]);
            } else {
                $label = __('admin.sla_remaining_days', ['days' => $daysLeft]);
            }

            return new self(
                state: 'warning',
                label: $label,
                dueAt: $dueAt,
                remainingWorkingDays: $daysLeft,
                urgencySeconds: $urgencySeconds,
            );
        }

        return new self(
            state: 'ok',
            label: __('admin.sla_remaining_days', ['days' => $daysLeft]),
            dueAt: $dueAt,
            remainingWorkingDays: $daysLeft,
            urgencySeconds: $urgencySeconds,
        );
    }

    public function isNearOrOverdue(): bool
    {
        return in_array($this->state, ['overdue', 'warning'], true);
    }

    public function isOverdue(): bool
    {
        return in_array($this->state, ['overdue', 'late'], true);
    }

    private static function resolveDueAt(Aspiration $aspiration, string $timezone): ?CarbonImmutable
    {
        if (in_array($aspiration->status, [AspirationStatus::Approved, AspirationStatus::InProgress], true)) {
            return $aspiration->sla_due_at !== null
                ? CarbonImmutable::instance($aspiration->sla_due_at)->setTimezone($timezone)
                : null;
        }

        if ($aspiration->status === AspirationStatus::Pending) {
            if ($aspiration->forwarded_at !== null) {
                return WorkingDays::addWorkingDays($aspiration->forwarded_at, 2);
            }

            if ($aspiration->created_at !== null) {
                return WorkingDays::addWorkingDays($aspiration->created_at, 1);
            }
        }

        return null;
    }
}

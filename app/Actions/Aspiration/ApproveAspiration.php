<?php

declare(strict_types=1);

namespace App\Actions\Aspiration;

use App\Enums\AspirationStatus;
use App\Events\AspirationStatusChanged;
use App\Models\Aspiration;
use App\Models\AspirationLog;
use App\Models\SlaPolicy;
use App\Models\User;
use App\Support\WorkingDays;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApproveAspiration
{
    public function handle(User $actor, Aspiration $aspiration, ?string $note = null): Aspiration
    {
        if (! $aspiration->status->canTransitionTo(AspirationStatus::Approved)) {
            throw ValidationException::withMessages([
                'status' => __('admin.err_invalid_transition'),
            ]);
        }

        if (! $aspiration->isForwarded()) {
            throw ValidationException::withMessages([
                'forwarded_at' => __('admin.err_not_forwarded'),
            ]);
        }

        if ($aspiration->priority === null) {
            throw ValidationException::withMessages([
                'priority' => __('admin.err_priority_required_to_forward'),
            ]);
        }

        $fromStatus = $aspiration->status;

        $updated = DB::transaction(function () use ($actor, $aspiration, $note, $fromStatus): Aspiration {
            $decidedAt = now();
            $slaDays = SlaPolicy::daysFor($aspiration->priority);
            $slaDueAt = WorkingDays::addWorkingDays($decidedAt, $slaDays);

            $aspiration->update([
                'status' => AspirationStatus::Approved,
                'decided_at' => $decidedAt,
                'decided_by' => $actor->id,
                'sla_due_at' => $slaDueAt->setTimezone((string) config('app.timezone', 'UTC')),
                'rejection_reason' => null,
                'rejection_note' => null,
            ]);

            $dueFormatted = $slaDueAt->translatedFormat('d M Y, H.i').' WIB';
            $logNote = __('admin.log_approved', ['due' => $dueFormatted]);

            if (filled($note)) {
                $logNote .= ' '.trim((string) $note);
            }

            AspirationLog::query()->create([
                'aspiration_id' => $aspiration->id,
                'from_status' => $fromStatus,
                'to_status' => AspirationStatus::Approved,
                'actor_id' => $actor->id,
                'note' => $logNote,
            ]);

            return $aspiration->refresh();
        });

        AspirationStatusChanged::dispatch($updated, $fromStatus, AspirationStatus::Approved, $actor);

        return $updated;
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Aspiration;

use App\Enums\AspirationStatus;
use App\Events\AspirationStatusChanged;
use App\Models\Aspiration;
use App\Models\AspirationLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordFollowUp
{
    public function handle(User $actor, Aspiration $aspiration, string $note): Aspiration
    {
        $canStart = $aspiration->status->canTransitionTo(AspirationStatus::InProgress);
        $alreadyInProgress = $aspiration->status === AspirationStatus::InProgress;

        if (! $canStart && ! $alreadyInProgress) {
            throw ValidationException::withMessages([
                'status' => __('admin.err_invalid_transition'),
            ]);
        }

        $trimmedNote = trim($note);
        if ($trimmedNote === '') {
            throw ValidationException::withMessages([
                'note' => __('validation.required', ['attribute' => 'catatan tindak lanjut']),
            ]);
        }

        $fromStatus = $aspiration->status;

        $updated = DB::transaction(function () use ($actor, $aspiration, $trimmedNote, $fromStatus, $canStart): Aspiration {
            if ($canStart) {
                $aspiration->update([
                    'status' => AspirationStatus::InProgress,
                ]);
            }

            AspirationLog::query()->create([
                'aspiration_id' => $aspiration->id,
                'from_status' => $fromStatus,
                'to_status' => AspirationStatus::InProgress,
                'actor_id' => $actor->id,
                'note' => __('admin.log_followup', ['note' => $trimmedNote]),
            ]);

            return $aspiration->refresh();
        });

        if ($canStart) {
            AspirationStatusChanged::dispatch($updated, $fromStatus, AspirationStatus::InProgress, $actor);
        }

        return $updated;
    }
}

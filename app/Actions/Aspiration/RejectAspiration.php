<?php

declare(strict_types=1);

namespace App\Actions\Aspiration;

use App\Enums\AspirationStatus;
use App\Enums\RejectionReason;
use App\Events\AspirationStatusChanged;
use App\Models\Aspiration;
use App\Models\AspirationLog;
use App\Models\Attachment;
use App\Models\User;
use App\Support\PrivateAttachmentStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RejectAspiration
{
    public function handle(
        User $actor,
        Aspiration $aspiration,
        RejectionReason $reason,
        string $note,
        ?UploadedFile $letter = null,
    ): Aspiration {
        if (! $aspiration->status->canTransitionTo(AspirationStatus::Rejected)) {
            throw ValidationException::withMessages([
                'status' => __('admin.err_invalid_transition'),
            ]);
        }

        if (! $aspiration->isForwarded()) {
            throw ValidationException::withMessages([
                'forwarded_at' => __('admin.err_not_forwarded'),
            ]);
        }

        $trimmedNote = trim($note);
        if ($trimmedNote === '') {
            throw ValidationException::withMessages([
                'rejection_note' => __('validation.required', ['attribute' => 'catatan penolakan']),
            ]);
        }

        $fromStatus = $aspiration->status;

        $updated = DB::transaction(function () use ($actor, $aspiration, $reason, $trimmedNote, $letter, $fromStatus): Aspiration {
            $aspiration->update([
                'status' => AspirationStatus::Rejected,
                'decided_at' => now(),
                'decided_by' => $actor->id,
                'rejection_reason' => $reason,
                'rejection_note' => $trimmedNote,
                'sla_due_at' => null,
            ]);

            if ($letter !== null) {
                PrivateAttachmentStorage::store($aspiration, $letter, Attachment::TYPE_REJECTION_LETTER);
            }

            AspirationLog::query()->create([
                'aspiration_id' => $aspiration->id,
                'from_status' => $fromStatus,
                'to_status' => AspirationStatus::Rejected,
                'actor_id' => $actor->id,
                'note' => __('admin.log_rejected', [
                    'reason' => $reason->label(),
                    'note' => $trimmedNote,
                ]),
            ]);

            return $aspiration->refresh();
        });

        AspirationStatusChanged::dispatch($updated, $fromStatus, AspirationStatus::Rejected, $actor);

        return $updated;
    }
}

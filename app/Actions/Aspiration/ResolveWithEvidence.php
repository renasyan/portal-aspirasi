<?php

declare(strict_types=1);

namespace App\Actions\Aspiration;

use App\Enums\AspirationStatus;
use App\Events\AspirationStatusChanged;
use App\Models\Aspiration;
use App\Models\AspirationLog;
use App\Models\Attachment;
use App\Models\User;
use App\Support\PrivateAttachmentStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResolveWithEvidence
{
    public function handle(
        User $actor,
        Aspiration $aspiration,
        ?UploadedFile $evidence,
        ?string $note = null,
    ): Aspiration {
        if (! $aspiration->status->canTransitionTo(AspirationStatus::Resolved)) {
            throw ValidationException::withMessages([
                'status' => __('admin.err_invalid_transition'),
            ]);
        }

        if ($evidence === null) {
            throw ValidationException::withMessages([
                'evidence' => __('admin.err_evidence_required'),
            ]);
        }

        $fromStatus = $aspiration->status;

        $updated = DB::transaction(function () use ($actor, $aspiration, $evidence, $note, $fromStatus): Aspiration {
            PrivateAttachmentStorage::store($aspiration, $evidence, Attachment::TYPE_EVIDENCE_RESOLUTION);

            $aspiration->update([
                'status' => AspirationStatus::Resolved,
                'resolved_at' => now(),
            ]);

            $trimmedNote = filled($note) ? trim((string) $note) : '';
            $logNote = $trimmedNote !== ''
                ? __('admin.log_resolved_with_note', ['note' => $trimmedNote])
                : __('admin.log_resolved');

            AspirationLog::query()->create([
                'aspiration_id' => $aspiration->id,
                'from_status' => $fromStatus,
                'to_status' => AspirationStatus::Resolved,
                'actor_id' => $actor->id,
                'note' => $logNote,
            ]);

            return $aspiration->refresh();
        });

        AspirationStatusChanged::dispatch($updated, $fromStatus, AspirationStatus::Resolved, $actor);

        return $updated;
    }
}

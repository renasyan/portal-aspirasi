<?php

declare(strict_types=1);

namespace App\Actions\Aspiration;

use App\Enums\AspirationStatus;
use App\Enums\Sentiment;
use App\Events\AspirationStatusChanged;
use App\Models\Aspiration;
use App\Models\AspirationLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcknowledgeAppreciation
{
    public function handle(User $actor, Aspiration $aspiration, string $note): Aspiration
    {
        if ($aspiration->status !== AspirationStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => __('admin.err_invalid_transition'),
            ]);
        }

        if ($aspiration->isForwarded()) {
            throw ValidationException::withMessages([
                'forwarded_at' => __('admin.err_already_forwarded'),
            ]);
        }

        if ($aspiration->effectiveSentiment() !== Sentiment::Positif) {
            throw ValidationException::withMessages([
                'sentiment' => __('admin.err_appreciation_must_be_positive'),
            ]);
        }

        $cleanNote = trim($note);
        if ($cleanNote === '') {
            throw ValidationException::withMessages([
                'note' => __('admin.err_appreciation_note_required'),
            ]);
        }

        $updated = DB::transaction(function () use ($actor, $aspiration, $cleanNote): Aspiration {
            $now = now();

            $aspiration->update([
                'status' => AspirationStatus::Resolved,
                'is_appreciation' => true,
                'decided_at' => $now,
                'decided_by' => $actor->id,
                'resolved_at' => $now,
                'sla_due_at' => null,
            ]);

            AspirationLog::query()->create([
                'aspiration_id' => $aspiration->id,
                'from_status' => AspirationStatus::Pending,
                'to_status' => AspirationStatus::Resolved,
                'actor_id' => $actor->id,
                'note' => $cleanNote,
            ]);

            return $aspiration->refresh();
        });

        AspirationStatusChanged::dispatch(
            $updated,
            AspirationStatus::Pending,
            AspirationStatus::Resolved,
            $actor,
        );

        return $updated;
    }
}

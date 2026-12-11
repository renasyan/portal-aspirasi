<?php

declare(strict_types=1);

namespace App\Actions\Aspiration;

use App\Enums\AspirationStatus;
use App\Enums\Sentiment;
use App\Models\Aspiration;
use App\Models\AspirationLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CorrectSentiment
{
    public function handle(User $actor, Aspiration $aspiration, Sentiment $sentiment): Aspiration
    {
        if ($aspiration->status !== AspirationStatus::Pending) {
            throw ValidationException::withMessages([
                'sentiment' => __('admin.err_invalid_transition'),
            ]);
        }

        return DB::transaction(function () use ($actor, $aspiration, $sentiment): Aspiration {
            $previous = $aspiration->effectiveSentiment();
            $fromLabel = $previous !== null
                ? __('admin.sentiment_'.$previous->value)
                : __('admin.sentiment_unclassified');
            $toLabel = __('admin.sentiment_'.$sentiment->value);

            $aspiration->update([
                'sentiment_corrected' => $sentiment,
            ]);

            AspirationLog::query()->create([
                'aspiration_id' => $aspiration->id,
                'from_status' => $aspiration->status,
                'to_status' => $aspiration->status,
                'actor_id' => $actor->id,
                'note' => __('admin.log_sentiment_corrected', [
                    'from' => $fromLabel,
                    'to' => $toLabel,
                ]),
            ]);

            return $aspiration->refresh();
        });
    }
}

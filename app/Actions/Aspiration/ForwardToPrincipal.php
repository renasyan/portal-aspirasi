<?php

declare(strict_types=1);

namespace App\Actions\Aspiration;

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\Sentiment;
use App\Models\Aspiration;
use App\Models\AspirationLog;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ForwardToPrincipal
{
    public function __construct(
        private readonly CorrectSentiment $correctSentiment,
        private readonly CorrectCategory $correctCategory,
        private readonly SetPriority $setPriority,
    ) {}

    public function handle(
        User $actor,
        Aspiration $aspiration,
        ?Priority $priority = null,
        ?Sentiment $sentiment = null,
        ?Category $category = null,
    ): Aspiration {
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

        return DB::transaction(function () use ($actor, $aspiration, $priority, $sentiment, $category): Aspiration {
            if ($sentiment !== null && $sentiment !== $aspiration->effectiveSentiment()) {
                $aspiration = $this->correctSentiment->handle($actor, $aspiration, $sentiment);
            }

            if ($category !== null && $category->id !== $aspiration->category_id) {
                $aspiration = $this->correctCategory->handle($actor, $aspiration, $category);
            }

            if ($priority !== null && $priority !== $aspiration->priority) {
                $aspiration = $this->setPriority->handle($actor, $aspiration, $priority);
            }

            if ($aspiration->priority === null) {
                throw ValidationException::withMessages([
                    'priority' => __('admin.err_priority_required_to_forward'),
                ]);
            }

            $aspiration->update([
                'forwarded_at' => now(),
            ]);

            $effectiveSentiment = $aspiration->effectiveSentiment();
            $sentimentLabel = $effectiveSentiment !== null
                ? __('admin.sentiment_'.$effectiveSentiment->value)
                : __('admin.sentiment_unclassified');

            AspirationLog::query()->create([
                'aspiration_id' => $aspiration->id,
                'from_status' => AspirationStatus::Pending,
                'to_status' => AspirationStatus::Pending,
                'actor_id' => $actor->id,
                'note' => __('admin.log_forwarded', [
                    'sentiment' => $sentimentLabel,
                    'priority' => __('admin.priority_'.$aspiration->priority->value),
                ]),
            ]);

            return $aspiration->refresh();
        });
    }
}

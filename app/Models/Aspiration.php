<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\RejectionReason;
use App\Enums\Sentiment;
use Database\Factories\AspirationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'ticket_code',
    'user_id',
    'category_id',
    'memo',
    'location',
    'status',
    'sentiment',
    'sentiment_confidence',
    'sentiment_model',
    'sentiment_corrected',
    'priority_suggested',
    'priority',
    'forwarded_at',
    'decided_at',
    'decided_by',
    'rejection_reason',
    'rejection_note',
    'sla_due_at',
    'resolved_at',
    'is_appreciation',
])]
class Aspiration extends Model
{
    /** @use HasFactory<AspirationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AspirationStatus::class,
            'sentiment' => Sentiment::class,
            'sentiment_confidence' => 'float',
            'sentiment_corrected' => Sentiment::class,
            'priority_suggested' => Priority::class,
            'priority' => Priority::class,
            'forwarded_at' => 'datetime',
            'decided_at' => 'datetime',
            'rejection_reason' => RejectionReason::class,
            'sla_due_at' => 'datetime',
            'resolved_at' => 'datetime',
            'is_appreciation' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @return HasMany<AspirationLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(AspirationLog::class)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /**
     * @return HasMany<Attachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    /**
     * @return HasMany<Attachment, $this>
     */
    public function submitterAttachments(): HasMany
    {
        return $this->attachments()->where('type', Attachment::TYPE_EVIDENCE_SUBMITTER);
    }

    /**
     * @return HasMany<Attachment, $this>
     */
    public function resolutionAttachments(): HasMany
    {
        return $this->attachments()->where('type', Attachment::TYPE_EVIDENCE_RESOLUTION);
    }

    /**
     * @return HasMany<Attachment, $this>
     */
    public function rejectionLetters(): HasMany
    {
        return $this->attachments()->where('type', Attachment::TYPE_REJECTION_LETTER);
    }

    public function effectiveSentiment(): ?Sentiment
    {
        return $this->sentiment_corrected ?? $this->sentiment;
    }

    public function effectivePriority(): ?Priority
    {
        return $this->priority ?? $this->priority_suggested;
    }

    public function isForwarded(): bool
    {
        return $this->forwarded_at !== null;
    }
}

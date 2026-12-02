<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

#[Fillable([
    'aspiration_id',
    'type',
    'disk',
    'path',
    'original_name',
    'mime',
    'size',
])]
class Attachment extends Model
{
    /** @use HasFactory<AttachmentFactory> */
    use HasFactory;

    public const TYPE_EVIDENCE_SUBMITTER = 'evidence_submitter';

    public const TYPE_EVIDENCE_RESOLUTION = 'evidence_resolution';

    public const TYPE_REJECTION_LETTER = 'rejection_letter';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Aspiration, $this>
     */
    public function aspiration(): BelongsTo
    {
        return $this->belongsTo(Aspiration::class);
    }

    public function signedUrl(): string
    {
        $minutes = (int) config('aspirasi.upload.signed_url_minutes', 10);

        return URL::temporarySignedRoute(
            'attachments.show',
            now()->addMinutes($minutes),
            ['attachment' => $this->id],
        );
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    public function formattedSize(): string
    {
        $bytes = max(0, (int) $this->size);

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }

        return max(1, (int) round($bytes / 1024)).' KB';
    }
}

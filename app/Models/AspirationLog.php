<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AspirationStatus;
use Database\Factories\AspirationLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'aspiration_id',
    'from_status',
    'to_status',
    'actor_id',
    'note',
    'created_at',
])]
class AspirationLog extends Model
{
    /** @use HasFactory<AspirationLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => AspirationStatus::class,
            'to_status' => AspirationStatus::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Aspiration, $this>
     */
    public function aspiration(): BelongsTo
    {
        return $this->belongsTo(Aspiration::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}

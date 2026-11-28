<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Priority;
use Database\Factories\SlaPolicyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['priority', 'days'])]
class SlaPolicy extends Model
{
    /** @use HasFactory<SlaPolicyFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => Priority::class,
            'days' => 'integer',
        ];
    }

    public static function daysFor(Priority $priority): int
    {
        $days = static::query()
            ->where('priority', $priority->value)
            ->value('days');

        return $days !== null ? (int) $days : $priority->defaultSlaDays();
    }
}

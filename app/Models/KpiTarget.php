<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\KpiTargetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kpi_code', 'target_value', 'unit'])]
class KpiTarget extends Model
{
    /** @use HasFactory<KpiTargetFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_value' => 'float',
        ];
    }
}

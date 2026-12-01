<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Priority;
use App\Models\SlaPolicy;
use Illuminate\Database\Seeder;

class SlaPolicySeeder extends Seeder
{
    public function run(): void
    {
        foreach (Priority::cases() as $priority) {
            SlaPolicy::query()->updateOrCreate(
                ['priority' => $priority->value],
                ['days' => $priority->defaultSlaDays()]
            );
        }
    }
}

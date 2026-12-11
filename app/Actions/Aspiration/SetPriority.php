<?php

declare(strict_types=1);

namespace App\Actions\Aspiration;

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Models\Aspiration;
use App\Models\AspirationLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetPriority
{
    public function handle(User $actor, Aspiration $aspiration, Priority $priority): Aspiration
    {
        if ($aspiration->status !== AspirationStatus::Pending) {
            throw ValidationException::withMessages([
                'priority' => __('admin.err_invalid_transition'),
            ]);
        }

        return DB::transaction(function () use ($actor, $aspiration, $priority): Aspiration {
            $aspiration->update([
                'priority' => $priority,
            ]);

            AspirationLog::query()->create([
                'aspiration_id' => $aspiration->id,
                'from_status' => $aspiration->status,
                'to_status' => $aspiration->status,
                'actor_id' => $actor->id,
                'note' => __('admin.log_priority_set', [
                    'priority' => __('admin.priority_'.$priority->value),
                ]),
            ]);

            return $aspiration->refresh();
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Aspiration;

use App\Enums\AspirationStatus;
use App\Models\Aspiration;
use App\Models\AspirationLog;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CorrectCategory
{
    public function handle(User $actor, Aspiration $aspiration, Category $category): Aspiration
    {
        if ($aspiration->status !== AspirationStatus::Pending) {
            throw ValidationException::withMessages([
                'category_id' => __('admin.err_invalid_transition'),
            ]);
        }

        $submitterRole = $aspiration->user?->primaryRole();

        if (! $category->is_active || ($submitterRole !== null && ! $category->supportsRole($submitterRole))) {
            throw ValidationException::withMessages([
                'category_id' => __('admin.err_category_invalid_for_role'),
            ]);
        }

        return DB::transaction(function () use ($actor, $aspiration, $category): Aspiration {
            $oldCategoryName = $aspiration->category?->name ?? '-';

            $aspiration->update([
                'category_id' => $category->id,
            ]);

            AspirationLog::query()->create([
                'aspiration_id' => $aspiration->id,
                'from_status' => $aspiration->status,
                'to_status' => $aspiration->status,
                'actor_id' => $actor->id,
                'note' => __('admin.log_category_corrected', [
                    'from' => $oldCategoryName,
                    'to' => $category->name,
                ]),
            ]);

            return $aspiration->refresh();
        });
    }
}

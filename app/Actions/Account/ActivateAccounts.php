<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Enums\ActivationStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ActivateAccounts
{
    /**
     * Activate one or more submitter accounts and record activator metadata.
     *
     * @param  list<int>  $userIds
     */
    public function handle(array $userIds, User $actor): int
    {
        if ($userIds === []) {
            return 0;
        }

        return DB::transaction(function () use ($userIds, $actor): int {
            $users = User::query()
                ->whereHas('roles', fn ($query) => $query->whereIn('name', Role::submitterValues()))
                ->whereIn('id', $userIds)
                ->where('activation_status', '!=', ActivationStatus::Aktif->value)
                ->lockForUpdate()
                ->get();

            $activatedAt = now();

            foreach ($users as $user) {
                $user->forceFill([
                    'activation_status' => ActivationStatus::Aktif,
                    'activated_at' => $activatedAt,
                    'activated_by' => $actor->id,
                ])->save();
            }

            return $users->count();
        });
    }
}

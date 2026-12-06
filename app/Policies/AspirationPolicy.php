<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Aspiration;
use App\Models\User;

class AspirationPolicy
{
    public function view(User $user, Aspiration $aspiration): bool
    {
        if ($user->primaryRole()?->isAdmin() === true) {
            return true;
        }

        return $aspiration->user_id === $user->id;
    }

    public function reviewByPj(User $user, Aspiration $aspiration): bool
    {
        return $user->primaryRole() === Role::Pj;
    }

    public function decideByKs(User $user, Aspiration $aspiration): bool
    {
        return $user->primaryRole() === Role::Ks;
    }

    public function followUpByPj(User $user, Aspiration $aspiration): bool
    {
        return $user->primaryRole() === Role::Pj;
    }
}

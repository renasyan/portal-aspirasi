<?php

declare(strict_types=1);

namespace App\Policies;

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
}

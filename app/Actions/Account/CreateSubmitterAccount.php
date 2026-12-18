<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Enums\ActivationStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as SpatieRole;

class CreateSubmitterAccount
{
    /**
     * Create a not-yet-active submitter account; the user activates it later via registration.
     */
    public function handle(Role $role, string $username, string $name, string $email, ?string $className = null): User
    {
        $user = User::query()->create([
            'username' => $username,
            'name' => trim($name),
            'email' => strtolower(trim($email)),
            'class_name' => filled($className) ? trim((string) $className) : null,
            // Unusable random password: the account cannot log in until activated.
            'password' => Hash::make(Str::random(32)),
            'activation_status' => ActivationStatus::BelumAktif,
            'activated_at' => null,
            'activated_by' => null,
        ]);

        SpatieRole::findOrCreate($role->value, 'web');
        $user->assignRole($role->value);

        return $user;
    }
}

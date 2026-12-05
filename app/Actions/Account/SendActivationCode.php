<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Enums\ActivationStatus;
use App\Enums\Role;
use App\Mail\AccountActivationCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

class SendActivationCode
{
    /**
     * Send activation code (username + password reset URL) to eligible submitter accounts.
     *
     * @param  list<int>  $userIds
     */
    public function handle(array $userIds): int
    {
        if ($userIds === []) {
            return 0;
        }

        $users = User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('name', Role::submitterValues()))
            ->whereIn('id', $userIds)
            ->where('activation_status', '!=', ActivationStatus::Aktif->value)
            ->get();

        $sentCount = 0;

        foreach ($users as $user) {
            if (! filled($user->email) || ! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $token = Password::broker()->createToken($user);
            $resetUrl = route('password.reset', [
                'token' => $token,
                'email' => $user->email,
            ]);

            Mail::to($user->email)->send(new AccountActivationCodeMail($user, $resetUrl));
            $sentCount++;
        }

        return $sentCount;
    }
}

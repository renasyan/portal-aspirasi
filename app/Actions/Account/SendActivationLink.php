<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Mail\AccountActivationMail;
use App\Models\User;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

class SendActivationLink
{
    /**
     * Whether a link was sent to this user too recently to send another one.
     */
    public function recentlySent(User $user): bool
    {
        $broker = Password::broker();

        return $broker instanceof PasswordBroker
            && $broker->getRepository()->recentlyCreatedToken($user);
    }

    /**
     * Send a one-time activation link (password-broker token) to the user's registered email.
     */
    public function handle(User $user): void
    {
        $token = Password::broker()->createToken($user);

        $activationUrl = route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]);

        Mail::to($user->email)->send(new AccountActivationMail($user, $activationUrl));
    }
}

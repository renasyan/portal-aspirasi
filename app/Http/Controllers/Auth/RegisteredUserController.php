<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Account\SendActivationLink;
use App\Enums\ActivationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterAccountRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Self-registration (activation) for submitter accounts that the school already imported.
 * No account is created here: the user proves they own the registered email by opening the
 * emailed link and setting a password (NewPasswordController), which activates the account.
 */
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterAccountRequest $request, SendActivationLink $sendActivationLink): RedirectResponse
    {
        $user = User::query()
            ->where('username', $request->username())
            ->whereHas('roles', fn ($query) => $query->where('name', $request->role()->value))
            ->first();

        if ($user === null) {
            return $this->fail('register.not_found');
        }

        if ($user->activation_status === ActivationStatus::Aktif) {
            return $this->fail('register.already_active');
        }

        if (! filled($user->email) || ! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return $this->fail('register.email_missing');
        }

        if ($sendActivationLink->recentlySent($user)) {
            return $this->fail('register.recently_sent');
        }

        try {
            $sendActivationLink->handle($user);
        } catch (Throwable $exception) {
            report($exception);

            return $this->fail('register.send_failed');
        }

        return redirect()->route('login')->with('status', __('register.link_sent', [
            'email' => $this->maskEmail($user->email),
            'minutes' => (int) config('auth.passwords.users.expire', 60),
        ]));
    }

    private function fail(string $messageKey): RedirectResponse
    {
        return back()
            ->withInput()
            ->withErrors(['identifier' => __($messageKey)]);
    }

    /**
     * ahmad.fauzi@gmail.com → ah*********@gmail.com
     */
    private function maskEmail(string $email): string
    {
        [$local, $domain] = explode('@', $email, 2);
        $visible = Str::substr($local, 0, min(2, Str::length($local)));

        return $visible.str_repeat('*', max(3, Str::length($local) - Str::length($visible))).'@'.$domain;
    }
}

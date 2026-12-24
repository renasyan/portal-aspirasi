<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\ActivationStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    /**
     * Display the password reset view.
     */
    public function create(Request $request): View
    {
        // Same token page serves first-time activation (registration link) and forgotten passwords.
        $email = $request->string('email')->toString();
        $isActivation = $email !== '' && User::query()
            ->where('email', $email)
            ->where('activation_status', '!=', ActivationStatus::Aktif->value)
            ->exists();

        return view('auth.reset-password', [
            'request' => $request,
            'isActivation' => $isActivation,
        ]);
    }

    /**
     * Handle an incoming new password request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $wasActivated = false;

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request, &$wasActivated): void {
                $attributes = [
                    'password' => Hash::make((string) $request->string('password')),
                    'remember_token' => Str::random(60),
                ];

                // Opening the emailed link proves ownership of the registered email: activate directly.
                if ($user->activation_status !== ActivationStatus::Aktif) {
                    $attributes['activation_status'] = ActivationStatus::Aktif;
                    $attributes['activated_at'] = now();
                    $attributes['activated_by'] = null;
                    $wasActivated = true;
                }

                $user->forceFill($attributes)->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            $messageKey = $wasActivated ? 'register.activated' : $status;

            return redirect()->route('login')->with('status', __($messageKey));
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }
}

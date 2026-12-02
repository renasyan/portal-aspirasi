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
        return view('auth.reset-password', ['request' => $request]);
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

        $isPendingActivation = false;

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request, &$isPendingActivation): void {
                $attributes = [
                    'password' => Hash::make((string) $request->string('password')),
                    'remember_token' => Str::random(60),
                ];

                if ($user->activation_status === ActivationStatus::BelumAktif) {
                    $attributes['activation_status'] = ActivationStatus::MenungguAktivasi;
                    $isPendingActivation = true;
                } elseif ($user->activation_status === ActivationStatus::MenungguAktivasi) {
                    $isPendingActivation = true;
                }

                $user->forceFill($attributes)->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            $messageKey = $isPendingActivation ? 'passwords.activation_submitted' : $status;

            return redirect()->route('login')->with('status', __($messageKey));
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }
}

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ __('register.mail_subject') }}</title>
</head>
<body style="font-family: 'Plus Jakarta Sans', Arial, sans-serif; color: #0f172a; line-height: 1.6; background-color: #f8fafc; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px;">
        <h1 style="font-size: 20px; font-weight: 800; color: #020617; margin: 0 0 12px;">
            {{ __('portal.school_name') }}
        </h1>
        <p style="margin: 0 0 12px;">{{ __('register.mail_greeting', ['name' => $user->name]) }}</p>
        <p style="margin: 0 0 16px; color: #475569;">{{ __('register.mail_intro') }}</p>

        <div style="background: #fff7ed; border: 1px solid #fed7aa; border-radius: 12px; padding: 14px 16px; margin-bottom: 20px;">
            <p style="margin: 0 0 4px; font-size: 12px; color: #9a3412; font-weight: 600;">
                {{ __('register.mail_username_label') }}
            </p>
            <p style="margin: 0; font-size: 18px; font-family: Consolas, monospace; font-weight: 700; color: #020617;">
                {{ $user->username }}
            </p>
            @if ($roleLabel !== '')
                <p style="margin: 8px 0 0; font-size: 12px; color: #475569;">
                    {{ __('register.mail_role_label') }}: <strong>{{ $roleLabel }}</strong>
                </p>
            @endif
        </div>

        <p style="margin: 0 0 20px;">
            <a
                href="{{ $activationUrl }}"
                style="display: inline-block; background: #f97316; color: #0f172a; text-decoration: none; font-weight: 800; font-size: 14px; padding: 12px 20px; border-radius: 12px;"
            >
                {{ __('register.mail_cta') }}
            </a>
        </p>

        <p style="margin: 0 0 12px; font-size: 13px; color: #475569;">
            {{ __('register.mail_expire_note', ['minutes' => $expireMinutes]) }}
        </p>
        <p style="margin: 0 0 12px; font-size: 13px; color: #475569;">
            {{ __('register.mail_ignore_note') }}
        </p>
        <p style="margin: 0; font-size: 12px; color: #64748b;">
            {{ __('register.mail_closing') }}
        </p>
    </div>
</body>
</html>

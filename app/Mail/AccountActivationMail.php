<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountActivationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly string $activationUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('register.mail_subject'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.account-activation',
            with: [
                'user' => $this->user,
                'roleLabel' => $this->user->primaryRole()?->label() ?? '',
                'activationUrl' => $this->activationUrl,
                'expireMinutes' => (int) config('auth.passwords.users.expire', 60),
            ],
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountActivationCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly string $resetUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('accounts.mail_subject'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.account-activation-code',
            with: [
                'user' => $this->user,
                'roleLabel' => $this->user->primaryRole()?->label() ?? '',
                'resetUrl' => $this->resetUrl,
            ],
        );
    }
}

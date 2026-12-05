<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Aspiration;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AspirationReceivedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Aspiration $aspiration,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $categoryName = $this->aspiration->category?->name ?? '-';

        return (new MailMessage)
            ->subject(__('portal.notification_submitted_subject', [
                'ticket' => $this->aspiration->ticket_code,
            ]))
            ->greeting(__('portal.notification_greeting', [
                'name' => $notifiable->name ?? '',
            ]))
            ->line(__('portal.notification_submitted_body', [
                'ticket' => $this->aspiration->ticket_code,
                'category' => $categoryName,
            ]))
            ->line(__('portal.notification_submitted_sla'));
    }
}

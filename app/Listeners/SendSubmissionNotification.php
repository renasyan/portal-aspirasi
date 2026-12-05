<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\AspirationSubmitted;
use App\Notifications\AspirationReceivedNotification;

class SendSubmissionNotification
{
    public function handle(AspirationSubmitted $event): void
    {
        $aspiration = $event->aspiration->loadMissing(['user', 'category']);

        if ($aspiration->user !== null && filled($aspiration->user->email)) {
            $aspiration->user->notify(new AspirationReceivedNotification($aspiration));
        }
    }
}

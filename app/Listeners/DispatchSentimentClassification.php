<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\AspirationSubmitted;
use App\Jobs\ClassifySentiment;

class DispatchSentimentClassification
{
    public function handle(AspirationSubmitted $event): void
    {
        ClassifySentiment::dispatch($event->aspiration);
    }
}

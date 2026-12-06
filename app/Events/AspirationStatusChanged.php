<?php

declare(strict_types=1);

namespace App\Events;

use App\Enums\AspirationStatus;
use App\Models\Aspiration;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AspirationStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Aspiration $aspiration,
        public AspirationStatus $fromStatus,
        public AspirationStatus $toStatus,
        public User $actor,
    ) {}
}

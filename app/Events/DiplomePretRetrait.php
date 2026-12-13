<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DiplomePretRetrait
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $diplomeId,
    ) {
    }
}

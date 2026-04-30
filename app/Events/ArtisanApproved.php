<?php

namespace App\Events;

use App\Models\ArtisanProfile;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ArtisanApproved
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public ArtisanProfile $profile,
    ) {}
}

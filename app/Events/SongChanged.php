<?php

namespace App\Events;

use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SongChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public User $user,
        public Song $song,
    ) {}
}

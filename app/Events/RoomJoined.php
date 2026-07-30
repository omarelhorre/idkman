<?php

namespace App\Events;

use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RoomJoined
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public User $user,
        public Room $room,
    ) {}
}

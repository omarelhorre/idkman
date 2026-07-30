<?php

namespace App\Events;

use App\Models\StudySession;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SessionEnded
{
    use Dispatchable, SerializesModels;

    public function __construct(public StudySession $session) {}
}

<?php

namespace App\Events;

use App\Models\StudySession;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SessionStarted
{
    use Dispatchable, SerializesModels;

    public function __construct(public StudySession $session) {}
}

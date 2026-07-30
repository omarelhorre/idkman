<?php

namespace App\Jobs;

use App\Services\GamificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecalculateGlobalRanks implements ShouldQueue
{
    use Queueable;

    public function handle(GamificationService $gamificationService): void
    {
        $gamificationService->recalculateGlobalRanks();
    }
}

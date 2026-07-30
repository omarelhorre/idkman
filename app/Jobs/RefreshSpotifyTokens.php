<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\SpotifyService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class RefreshSpotifyTokens implements ShouldQueue
{
    use Queueable;

    public function handle(SpotifyService $spotifyService): void
    {
        User::whereNotNull('spotify_refresh_token')
            ->where('spotify_token_expires_at', '<=', now()->addMinutes(5))
            ->chunk(50, function ($users) use ($spotifyService) {
                foreach ($users as $user) {
                    try {
                        $spotifyService->refreshTokenIfNeeded($user);
                    } catch (\Throwable $e) {
                        Log::warning("Failed to refresh token for user {$user->id}: {$e->getMessage()}");
                    }
                }
            });
    }
}

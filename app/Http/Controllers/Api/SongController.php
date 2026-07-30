<?php

namespace App\Http\Controllers\Api;

use App\Events\SongChanged;
use App\Http\Controllers\Controller;
use App\Models\StudySession;
use App\Services\SpotifyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SongController extends Controller
{
    public function __construct(private SpotifyService $spotifyService) {}

    public function sync(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'spotify_track_id' => 'required|string',
            'name' => 'required|string',
            'artist' => 'required|string',
            'duration_ms' => 'required|integer',
        ]);

        $user = $request->user();
        $song = $this->spotifyService->syncSong($user, $validated);

        $activeSession = StudySession::where('user_id', $user->id)
            ->whereNull('ended_at')
            ->first();

        if ($activeSession) {
            $alreadyRecorded = $activeSession->songs()
                ->where('song_id', $song->id)
                ->wherePivot('recorded_at', '>=', now()->subMinute())
                ->exists();

            if (! $alreadyRecorded) {
                $activeSession->songs()->attach($song->id, [
                    'was_focused' => $activeSession->status->value === 'LOCKED_IN',
                    'recorded_at' => now(),
                ]);
            }

            SongChanged::dispatch($user, $song);
        }

        return response()->json(['song' => $song]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FocusProfileService;
use App\Services\SpotifyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FocusProfileController extends Controller
{
    public function __construct(
        private FocusProfileService $focusProfileService,
        private SpotifyService $spotifyService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('focusProfile');
        $profile = $user->focusProfile;

        if (! $profile || $profile->total_focused_songs < 10) {
            return response()->json([
                'focus_profile' => $profile,
                'insight' => 'Not enough data yet. Keep studying to build your focus profile!',
                'recommendations' => null,
            ]);
        }

        $seeds = $this->focusProfileService->getRecommendationSeeds($user);
        $recommendations = $seeds ? $this->spotifyService->getRecommendations($user, $seeds) : null;

        return response()->json([
            'focus_profile' => $profile,
            'insight' => $profile->generateInsight(),
            'recommendations' => $recommendations,
        ]);
    }
}

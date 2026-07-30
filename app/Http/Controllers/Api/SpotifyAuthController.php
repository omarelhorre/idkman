<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FocusProfile;
use App\Models\Streak;
use App\Models\User;
use App\Services\SpotifyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class SpotifyAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('spotify')
            ->scopes(SpotifyService::scopes())
            ->redirect();
    }

    public function callback(): JsonResponse
    {
        $spotifyUser = Socialite::driver('spotify')->user();

        $user = User::updateOrCreate(
            ['spotify_id' => $spotifyUser->getId()],
            [
                'username' => $spotifyUser->getNickname() ?? $spotifyUser->getName(),
                'email' => $spotifyUser->getEmail(),
                'spotify_access_token' => $spotifyUser->token,
                'spotify_refresh_token' => $spotifyUser->refreshToken,
                'spotify_token_expires_at' => now()->addSeconds($spotifyUser->expiresIn),
                'avatar' => $spotifyUser->getAvatar(),
            ]
        );

        Streak::firstOrCreate(['user_id' => $user->id]);
        FocusProfile::firstOrCreate(['user_id' => $user->id]);

        Auth::login($user);

        return response()->json([
            'user' => $user->load(['streak', 'focusProfile']),
            'level' => $user->level()->value,
        ]);
    }
}

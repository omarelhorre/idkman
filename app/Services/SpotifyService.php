<?php

namespace App\Services;

use App\Enums\Speechiness;
use App\Models\Song;
use App\Models\User;
use Illuminate\Support\Facades\Http;

class SpotifyService
{
    private const BASE_URL = 'https://api.spotify.com/v1';
    private const TOKEN_URL = 'https://accounts.spotify.com/api/token';
    private const SCOPES = [
        'user-read-playback-state',
        'user-modify-playback-state',
        'user-read-currently-playing',
        'streaming',
        'playlist-modify-public',
        'playlist-modify-private',
    ];

    public static function scopes(): array
    {
        return self::SCOPES;
    }

    public function refreshTokenIfNeeded(User $user): User
    {
        if (! $user->isSpotifyTokenExpired()) {
            return $user;
        }

        $response = Http::asForm()->post(self::TOKEN_URL, [
            'grant_type' => 'refresh_token',
            'refresh_token' => $user->spotify_refresh_token,
            'client_id' => config('services.spotify.client_id'),
            'client_secret' => config('services.spotify.client_secret'),
        ]);

        if ($response->failed()) {
            throw new \RuntimeException('Failed to refresh Spotify token');
        }

        $data = $response->json();

        $user->update([
            'spotify_access_token' => $data['access_token'],
            'spotify_token_expires_at' => now()->addSeconds($data['expires_in']),
            'spotify_refresh_token' => $data['refresh_token'] ?? $user->spotify_refresh_token,
        ]);

        return $user->fresh();
    }

    public function getCurrentlyPlaying(User $user): ?array
    {
        $user = $this->refreshTokenIfNeeded($user);

        $response = Http::withToken($user->spotify_access_token)
            ->get(self::BASE_URL . '/me/player/currently-playing');

        if ($response->status() === 204 || $response->failed()) {
            return null;
        }

        $data = $response->json();
        if (! isset($data['item'])) {
            return null;
        }

        $track = $data['item'];

        return [
            'spotify_track_id' => $track['id'],
            'name' => $track['name'],
            'artist' => collect($track['artists'])->pluck('name')->implode(', '),
            'duration_ms' => $track['duration_ms'],
            'is_playing' => $data['is_playing'],
            'progress_ms' => $data['progress_ms'],
        ];
    }

    public function getAudioFeatures(User $user, string $trackId): ?array
    {
        $user = $this->refreshTokenIfNeeded($user);

        $response = Http::withToken($user->spotify_access_token)
            ->get(self::BASE_URL . "/audio-features/{$trackId}");

        if ($response->failed()) {
            return null;
        }

        return $response->json();
    }

    public function syncSong(User $user, array $trackData): Song
    {
        $song = Song::where('spotify_track_id', $trackData['spotify_track_id'])->first();

        if ($song) {
            return $song;
        }

        $features = $this->getAudioFeatures($user, $trackData['spotify_track_id']);

        $speechinessValue = $features['speechiness'] ?? null;

        return Song::create([
            'spotify_track_id' => $trackData['spotify_track_id'],
            'name' => $trackData['name'],
            'artist' => $trackData['artist'],
            'duration_ms' => $trackData['duration_ms'],
            'instrumentalness' => $features['instrumentalness'] ?? null,
            'energy' => $features['energy'] ?? null,
            'tempo' => $features['tempo'] ?? null,
            'valence' => $features['valence'] ?? null,
            'speechiness_value' => $speechinessValue,
            'speechiness' => $speechinessValue !== null
                ? ($speechinessValue > 0.5 ? Speechiness::VOCAL : Speechiness::INSTRUMENTAL)
                : null,
        ]);
    }

    public function getRecommendations(User $user, array $seedParams): ?array
    {
        $user = $this->refreshTokenIfNeeded($user);

        $response = Http::withToken($user->spotify_access_token)
            ->get(self::BASE_URL . '/recommendations', $seedParams);

        if ($response->failed()) {
            return null;
        }

        return $response->json();
    }
}

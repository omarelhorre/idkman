<?php

namespace App\Services;

use App\Models\FocusProfile;
use App\Models\Song;
use App\Models\StudySession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FocusProfileService
{
    public function recalculate(User $user, StudySession $session): void
    {
        $focusedSongCount = $session->songs()->wherePivot('was_focused', true)->count();
        if ($focusedSongCount < 10) {
            return;
        }

        $averages = DB::table('session_songs')
            ->join('songs', 'songs.id', '=', 'session_songs.song_id')
            ->join('study_sessions', 'study_sessions.id', '=', 'session_songs.study_session_id')
            ->where('study_sessions.user_id', $user->id)
            ->where('session_songs.was_focused', true)
            ->whereNotNull('songs.tempo')
            ->select([
                DB::raw('AVG(songs.tempo) as avg_tempo'),
                DB::raw('AVG(songs.energy) as avg_energy'),
                DB::raw('AVG(songs.valence) as avg_valence'),
                DB::raw('AVG(songs.instrumentalness) as avg_instrumentalness'),
                DB::raw('AVG(songs.speechiness_value) as avg_speechiness'),
                DB::raw('COUNT(*) as total_focused_songs'),
            ])
            ->first();

        FocusProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'avg_tempo' => $averages->avg_tempo ?? 0,
                'avg_energy' => $averages->avg_energy ?? 0,
                'avg_valence' => $averages->avg_valence ?? 0,
                'avg_instrumentalness' => $averages->avg_instrumentalness ?? 0,
                'avg_speechiness' => $averages->avg_speechiness ?? 0,
                'total_focused_songs' => $averages->total_focused_songs ?? 0,
            ]
        );
    }

    public function getRecommendationSeeds(User $user): ?array
    {
        $profile = $user->focusProfile;
        if (! $profile || $profile->total_focused_songs < 10) {
            return null;
        }

        return [
            'target_tempo' => round($profile->avg_tempo),
            'target_energy' => round($profile->avg_energy, 2),
            'target_valence' => round($profile->avg_valence, 2),
            'target_instrumentalness' => round($profile->avg_instrumentalness, 2),
            'seed_genres' => 'study,ambient,classical,lo-fi',
            'limit' => 20,
        ];
    }
}

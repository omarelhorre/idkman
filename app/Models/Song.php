<?php

namespace App\Models;

use App\Enums\Speechiness;
use Illuminate\Database\Eloquent\Model;

class Song extends Model
{
    protected $fillable = [
        'spotify_track_id',
        'name',
        'artist',
        'duration_ms',
        'instrumentalness',
        'energy',
        'tempo',
        'valence',
        'speechiness_value',
        'speechiness',
    ];

    protected function casts(): array
    {
        return [
            'instrumentalness' => 'float',
            'energy' => 'float',
            'tempo' => 'float',
            'valence' => 'float',
            'speechiness_value' => 'float',
            'speechiness' => Speechiness::class,
        ];
    }
}

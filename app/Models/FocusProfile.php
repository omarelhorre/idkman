<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FocusProfile extends Model
{
    protected $fillable = [
        'user_id',
        'avg_tempo',
        'avg_energy',
        'avg_valence',
        'avg_instrumentalness',
        'avg_speechiness',
        'total_focused_songs',
    ];

    protected function casts(): array
    {
        return [
            'avg_tempo' => 'float',
            'avg_energy' => 'float',
            'avg_valence' => 'float',
            'avg_instrumentalness' => 'float',
            'avg_speechiness' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function generateInsight(): string
    {
        $type = $this->avg_instrumentalness > 0.5 ? 'instrumental' : 'vocal';
        $tempo = round($this->avg_tempo);

        return "You focus best on {$type} tracks around {$tempo} BPM";
    }
}

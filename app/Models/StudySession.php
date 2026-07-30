<?php

namespace App\Models;

use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudySession extends Model
{
    protected $fillable = [
        'user_id',
        'room_id',
        'started_at',
        'ended_at',
        'focused_minutes',
        'status',
        'subject',
        'points_earned',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'status' => UserStatus::class,
            'points_earned' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function songs()
    {
        return $this->belongsToMany(Song::class, 'session_songs')
            ->withPivot('was_focused', 'recorded_at');
    }

    public function isActive(): bool
    {
        return $this->ended_at === null;
    }
}

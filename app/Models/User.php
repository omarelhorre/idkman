<?php

namespace App\Models;

use App\Enums\Level;
use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'spotify_id',
        'username',
        'email',
        'spotify_access_token',
        'spotify_refresh_token',
        'spotify_token_expires_at',
        'global_rank',
        'studify_points',
        'status',
        'avatar',
    ];

    protected $hidden = [
        'spotify_access_token',
        'spotify_refresh_token',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'spotify_token_expires_at' => 'datetime',
            'studify_points' => 'float',
            'status' => UserStatus::class,
        ];
    }

    public function level(): Level
    {
        return Level::fromPoints($this->studify_points);
    }

    public function streak(): HasOne
    {
        return $this->hasOne(Streak::class);
    }

    public function focusProfile(): HasOne
    {
        return $this->hasOne(FocusProfile::class);
    }

    public function studySessions(): HasMany
    {
        return $this->hasMany(StudySession::class);
    }

    public function hostedRooms(): HasMany
    {
        return $this->hasMany(Room::class, 'host_id');
    }

    public function rooms()
    {
        return $this->belongsToMany(Room::class, 'room_members')->withPivot('joined_at');
    }

    public function isSpotifyTokenExpired(): bool
    {
        return $this->spotify_token_expires_at === null
            || $this->spotify_token_expires_at->isPast();
    }
}

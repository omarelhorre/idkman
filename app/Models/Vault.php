<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vault extends Model
{
    protected $fillable = [
        'room_id',
        'unlocked_slots',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function songs()
    {
        return $this->belongsToMany(Song::class, 'vault_songs')
            ->withPivot('added_by_user_id')
            ->withTimestamps();
    }

    public function hasAvailableSlots(): bool
    {
        return $this->songs()->count() < $this->unlocked_slots;
    }
}

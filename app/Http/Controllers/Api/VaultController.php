<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\Song;
use App\Models\StudySession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VaultController extends Controller
{
    public function index(Room $room): JsonResponse
    {
        $vault = $room->vault;

        if (! $vault) {
            return response()->json(['message' => 'Vault not found'], 404);
        }

        $vault->load('songs');

        return response()->json([
            'vault' => $vault,
            'songs' => $vault->songs,
            'slots_used' => $vault->songs->count(),
            'slots_available' => $vault->unlocked_slots,
        ]);
    }

    public function store(Request $request, Room $room): JsonResponse
    {
        $validated = $request->validate([
            'song_id' => 'required|exists:songs,id',
        ]);

        $user = $request->user();
        $vault = $room->vault;

        if (! $vault) {
            return response()->json(['message' => 'Vault not found'], 404);
        }

        if (! $vault->hasAvailableSlots()) {
            return response()->json(['message' => 'Vault is full'], 422);
        }

        $activeSession = StudySession::where('user_id', $user->id)
            ->where('room_id', $room->id)
            ->whereNull('ended_at')
            ->first();

        if (! $activeSession) {
            return response()->json(['message' => 'You must be in an active session'], 403);
        }

        $alreadyAddedThisSession = $vault->songs()
            ->wherePivot('added_by_user_id', $user->id)
            ->where('vault_songs.created_at', '>=', $activeSession->started_at)
            ->exists();

        if ($alreadyAddedThisSession) {
            return response()->json(['message' => 'You can only add 1 song per session'], 422);
        }

        if ($vault->songs()->where('song_id', $validated['song_id'])->exists()) {
            return response()->json(['message' => 'Song already in vault'], 409);
        }

        $vault->songs()->attach($validated['song_id'], [
            'added_by_user_id' => $user->id,
        ]);

        return response()->json([
            'message' => 'Song added to vault',
            'vault' => $vault->fresh()->load('songs'),
        ], 201);
    }
}

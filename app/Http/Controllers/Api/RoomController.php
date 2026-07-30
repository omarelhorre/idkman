<?php

namespace App\Http\Controllers\Api;

use App\Events\RoomJoined;
use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\Vault;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index(): JsonResponse
    {
        $rooms = Room::where('is_public', true)
            ->withCount('members')
            ->with('host:id,username,avatar')
            ->get();

        return response()->json(['rooms' => $rooms]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'is_public' => 'boolean',
            'spotify_playlist_id' => 'nullable|string',
        ]);

        $room = Room::create([
            ...$validated,
            'host_id' => $request->user()->id,
        ]);

        $room->members()->attach($request->user()->id);

        Vault::create(['room_id' => $room->id]);

        return response()->json(['room' => $room->load(['host', 'members', 'vault'])], 201);
    }

    public function show(Room $room): JsonResponse
    {
        $room->load(['host:id,username,avatar', 'members:id,username,avatar,status', 'vault']);

        return response()->json(['room' => $room]);
    }

    public function join(Request $request, Room $room): JsonResponse
    {
        $user = $request->user();

        if ($room->members()->where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'Already a member'], 409);
        }

        $room->members()->attach($user->id);

        RoomJoined::dispatch($user, $room);

        return response()->json([
            'message' => 'Joined room',
            'room' => $room->load(['members:id,username,avatar']),
        ]);
    }

    public function leave(Request $request, Room $room): JsonResponse
    {
        $user = $request->user();

        if ($room->host_id === $user->id) {
            return response()->json(['message' => 'Host cannot leave the room'], 403);
        }

        $room->members()->detach($user->id);

        return response()->json(['message' => 'Left room']);
    }
}

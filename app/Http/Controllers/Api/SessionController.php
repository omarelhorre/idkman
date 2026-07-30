<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserStatus;
use App\Events\SessionEnded;
use App\Events\SessionStarted;
use App\Http\Controllers\Controller;
use App\Models\StudySession;
use App\Services\FocusProfileService;
use App\Services\GamificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    public function __construct(
        private GamificationService $gamificationService,
        private FocusProfileService $focusProfileService,
    ) {}

    public function start(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'subject' => 'nullable|string|max:255',
        ]);

        $user = $request->user();

        $activeSession = StudySession::where('user_id', $user->id)
            ->whereNull('ended_at')
            ->first();

        if ($activeSession) {
            return response()->json(['message' => 'You already have an active session'], 409);
        }

        if (! $user->rooms()->where('rooms.id', $validated['room_id'])->exists()) {
            return response()->json(['message' => 'You must join the room first'], 403);
        }

        $session = StudySession::create([
            'user_id' => $user->id,
            'room_id' => $validated['room_id'],
            'subject' => $validated['subject'] ?? null,
            'status' => UserStatus::LOCKED_IN,
        ]);

        $user->update(['status' => UserStatus::LOCKED_IN]);

        SessionStarted::dispatch($session);

        return response()->json(['session' => $session], 201);
    }

    public function updateStatus(Request $request, StudySession $session): JsonResponse
    {
        if ($session->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (! $session->isActive()) {
            return response()->json(['message' => 'Session is not active'], 400);
        }

        $validated = $request->validate([
            'status' => 'required|in:LOCKED_IN,AWAY_FROM_THE_BOOKS',
        ]);

        $status = UserStatus::from($validated['status']);
        $session->update(['status' => $status]);
        $request->user()->update(['status' => $status]);

        return response()->json(['session' => $session]);
    }

    public function end(Request $request, StudySession $session): JsonResponse
    {
        if ($session->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (! $session->isActive()) {
            return response()->json(['message' => 'Session already ended'], 400);
        }

        $session->update(['ended_at' => now()]);

        $focusedMinutes = $session->songs()
            ->wherePivot('was_focused', true)
            ->count();
        $session->update(['focused_minutes' => $focusedMinutes]);

        $points = $this->gamificationService->calculateSessionPoints($session);
        $session->update(['points_earned' => $points]);

        $user = $request->user();
        $this->gamificationService->awardPoints($user, $points);
        $this->gamificationService->updateStreak($user);
        $this->focusProfileService->recalculate($user, $session);

        $user->update(['status' => UserStatus::AWAY_FROM_THE_BOOKS]);

        SessionEnded::dispatch($session);

        return response()->json([
            'session' => $session->fresh(),
            'points_earned' => $points,
        ]);
    }

    public function summary(StudySession $session, Request $request): JsonResponse
    {
        if ($session->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $session->load('songs');
        $user = $request->user()->load('focusProfile');

        $focusedSongs = $session->songs->filter(fn ($s) => $s->pivot->was_focused);

        return response()->json([
            'session' => $session,
            'stats' => [
                'total_minutes' => $session->started_at->diffInMinutes($session->ended_at ?? now()),
                'focused_minutes' => $session->focused_minutes,
                'points_earned' => $session->points_earned,
                'songs_count' => $session->songs->count(),
                'focused_songs_count' => $focusedSongs->count(),
            ],
            'focus_insight' => $user->focusProfile?->generateInsight(),
        ]);
    }
}

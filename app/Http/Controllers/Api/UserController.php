<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load(['streak', 'focusProfile']);

        return response()->json([
            'user' => $user,
            'level' => $user->level()->value,
        ]);
    }

    public function leaderboard(): JsonResponse
    {
        $users = User::orderBy('global_rank')
            ->where('global_rank', '>', 0)
            ->limit(50)
            ->get(['id', 'username', 'studify_points', 'global_rank', 'avatar']);

        return response()->json([
            'leaderboard' => $users->map(fn ($user) => [
                'id' => $user->id,
                'username' => $user->username,
                'studify_points' => $user->studify_points,
                'global_rank' => $user->global_rank,
                'level' => $user->level()->value,
                'avatar' => $user->avatar,
            ]),
        ]);
    }
}

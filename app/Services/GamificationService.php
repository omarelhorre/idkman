<?php

namespace App\Services;

use App\Models\StudySession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class GamificationService
{
    public function calculateSessionPoints(StudySession $session): float
    {
        $totalMinutes = $session->started_at->diffInMinutes($session->ended_at);
        $focusedMinutes = $session->focused_minutes;
        $unfocusedMinutes = $totalMinutes - $focusedMinutes;

        $points = ($focusedMinutes * 1.0) + ($unfocusedMinutes * 0.5);

        $pomodoroCount = intdiv($focusedMinutes, 25);
        $points += $pomodoroCount * 10;

        $memberCount = $session->room->members()->count();
        if ($memberCount >= 2) {
            $points += 50;
        }

        return round($points, 2);
    }

    public function awardPoints(User $user, float $points): void
    {
        $user->increment('studify_points', $points);
    }

    public function updateStreak(User $user): void
    {
        $streak = $user->streak ?? $user->streak()->create([
            'current_streak' => 0,
            'longest_streak' => 0,
        ]);

        $today = Carbon::today();
        $lastStudied = $streak->last_studied_at;

        if ($lastStudied && $lastStudied->isToday()) {
            return;
        }

        if ($lastStudied && $lastStudied->isYesterday()) {
            $streak->current_streak++;
        } else {
            $streak->current_streak = 1;
        }

        if ($streak->current_streak > $streak->longest_streak) {
            $streak->longest_streak = $streak->current_streak;
        }

        $streak->last_studied_at = $today;
        $streak->save();

        $this->checkStreakMilestones($streak->current_streak, $user);
    }

    private function checkStreakMilestones(int $currentStreak, User $user): void
    {
        $milestones = [3 => 1, 7 => 2, 30 => 5];

        foreach ($milestones as $days => $slots) {
            if ($currentStreak === $days) {
                $rooms = $user->hostedRooms()->with('vault')->get();
                foreach ($rooms as $room) {
                    $vault = $room->vault;
                    if ($vault) {
                        $vault->increment('unlocked_slots', $slots);
                    }
                }
            }
        }
    }

    public function recalculateGlobalRanks(): void
    {
        DB::statement('
            UPDATE users SET global_rank = ranked.rank
            FROM (
                SELECT id, ROW_NUMBER() OVER (ORDER BY studify_points DESC) as rank
                FROM users
            ) as ranked
            WHERE users.id = ranked.id
        ');
    }
}

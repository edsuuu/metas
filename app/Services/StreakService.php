<?php

namespace App\Services;

use App\Models\Goal;
use App\Models\Streak;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class StreakService
{
    /**
     * Record a streak for a goal.
     * Returns the streak (new or existing) or null if already completed today.
     *
     * @param Goal $goal
     * @return Streak|null
     */
    public function recordStreak(Goal $goal): ?Streak
    {
        $today = Carbon::today()->toDateString();

        try {
            // Try to create a streak for today
            // Unique constraint (goal_id, completed_date) will prevent duplicates
            $streak = Streak::create([
                'goal_id' => $goal->id,
                'completed_date' => $today,
            ]);

            DB::afterCommit(fn () => $this->forgetCachedGlobalStreak($goal->user_id));

            Log::info("Recorded streak for Goal {$goal->id} on {$today}.");

            return $streak;
        } catch (UniqueConstraintViolationException) {
            Log::info("Streak already exists for Goal {$goal->id} on {$today}. Skipping.");
            return null;
        }
    }

    /**
     * Check if a streak is broken and reset if necessary.
     * This could be a scheduled task.
     */
    public function checkAndResetStreaks(User $user)
    {
        // ... implementation for background worker ...
    }

    /**
     * Get the user's global streak (consecutive days with at least one completed goal).
     *
     * @param User $user
     * @return int
     */
    public function getGlobalStreak(User $user): int
    {
        // Get all unique dates where user completed a goal
        // Using the new completed_date column for accurate timezone-aware calculations
        $dates = Streak::whereHas('goal', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
        ->select('completed_date')
        ->distinct()
        ->orderByDesc('completed_date')
        ->pluck('completed_date')
        ->map(function ($date) {
            return Carbon::parse($date)->startOfDay();
        });

        if ($dates->isEmpty()) {
            return 0;
        }

        $today = Carbon::today(config('app.timezone'))->startOfDay();
        $yesterday = Carbon::yesterday(config('app.timezone'))->startOfDay();

        $firstDate = $dates->first();

        // If most recent streak is before yesterday, streak is broken
        if ($firstDate->lt($yesterday)) {
            return 0;
        }

        // Count consecutive days starting from the most recent date
        $streak = 0;
        $expectedDate = $firstDate->copy();

        foreach ($dates as $date) {
            if ($date->eq($expectedDate)) {
                $streak++;
                $expectedDate->subDay();
            } else {
                break;
            }
        }

        return $streak;
    }

    /**
     * Ofensiva mostrada no topo de toda página. Vale por 5 minutos ou até mudar.
     */
    public function getCachedGlobalStreak(User $user): int
    {
        return Cache::remember("global-streak:{$user->id}", now()->addMinutes(5), fn (): int => $this->getGlobalStreak($user));
    }

    public function forgetCachedGlobalStreak(int $userId): void
    {
        Cache::forget("global-streak:{$userId}");
    }

    /**
     * Get number of streaks completed today.
     */
    public function getTodayCompletions(User $user): int
    {
        return Streak::whereHas('goal', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
        ->where('completed_date', Carbon::today()->toDateString())
        ->count();
    }
}

<?php

declare(strict_types=1);

namespace App\Missions\Actions;

use App\Missions\Mechanics\MissionGoalChecker;
use App\Missions\Mechanics\MissionStreakCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Shared\Enums\MissionGoal;
use Shared\Enums\MissionKind;
use Shared\Models\User;
use Shared\Models\UserMission;
use Shared\ValueObjects\MissionReward;

/**
 * @phpstan-import-type MissionContext from MissionGoalChecker
 * @phpstan-import-type MissionRewardArray from MissionReward
 */
final class AdvanceMissionsAction
{
    private User $user;

    private MissionGoal $goal;

    /** @var MissionContext */
    private array $context;

    private int $amount;

    private bool $hasCompletedDaily = false;

    /**
     * @param  MissionContext  $context
     */
    public function handle(User $user, MissionGoal $goal, array $context = [], int $amount = 1): void
    {
        $this->user    = $user;
        $this->goal    = $goal;
        $this->context = $context;
        $this->amount  = $amount;

        DB::transaction(function (): void {
            new EnsureDailyMissionsAction()->handle($this->user);

            $missionGoalChecker = new MissionGoalChecker;

            foreach ($this->loadOpenMissions() as $mission) {
                if ($missionGoalChecker->matches($mission, $this->goal, $this->context)) {
                    $this->advance($mission);
                }
            }

            if ($this->hasCompletedDaily && $this->hasFinishedTodaysDailies()) {
                $this->extendStreak();
            }
        });
    }

    /**
     * @return Collection<int, UserMission>
     */
    private function loadOpenMissions(): Collection
    {
        return UserMission::query()
            ->whereBelongsTo($this->user)
            ->where('goal', $this->goal)
            ->whereNull('completed_at')
            ->where(fn (Builder $query) => $query
                ->where('kind', MissionKind::ACHIEVEMENT)
                ->orWhere(fn (Builder $query) => $query->where('kind', MissionKind::DAILY)->whereDate('date', today())))
            ->get();
    }

    private function advance(UserMission $mission): void
    {
        $progress = $this->isReachGoal()
            ? max($mission->progress, $this->amount)
            : $mission->progress + $this->amount;

        $mission->progress = min($progress, $mission->target);

        if ($mission->progress >= $mission->target) {
            $mission->completed_at = now();

            $this->hasCompletedDaily = $this->hasCompletedDaily || $mission->kind === MissionKind::DAILY;
        }

        $mission->save();
    }

    private function hasFinishedTodaysDailies(): bool
    {
        return UserMission::query()
            ->whereBelongsTo($this->user)
            ->where('kind', MissionKind::DAILY)
            ->whereDate('date', today())
            ->whereNull('completed_at')
            ->doesntExist();
    }

    private function extendStreak(): void
    {
        $user = User::query()->whereKey($this->user->id)->firstOrFail();

        if ($user->streak_last_completed_on?->isToday() === true) {
            return;
        }

        $streakCalculator = new MissionStreakCalculator;

        $user->mission_streak           = $streakCalculator->streakAfterFinishingToday($user);
        $user->streak_last_completed_on = today();
        $user->save();

        if ($streakCalculator->earnsBonus($user->mission_streak)) {
            $this->createStreakBonus($user->mission_streak);
        }
    }

    private function createStreakBonus(int $streak): void
    {
        /** @var MissionRewardArray $reward */
        $reward = config('game.missions.streak_bonus_reward');

        UserMission::query()->create([
            'user_id'         => $this->user->id,
            'kind'            => MissionKind::STREAK_BONUS,
            'date'            => today(),
            'description'     => "{$streak}-day streak bonus",
            'goal'            => MissionGoal::KEEP_DAILY_STREAK,
            'goal_parameters' => [],
            'target'          => $streak,
            'progress'        => $streak,
            'reward'          => MissionReward::fromArray($reward),
            'completed_at'    => now(),
        ]);
    }

    private function isReachGoal(): bool
    {
        return in_array($this->goal, [MissionGoal::REACH_LEVEL, MissionGoal::REACH_BOOST, MissionGoal::EARN_REGION_BADGES], true);
    }
}

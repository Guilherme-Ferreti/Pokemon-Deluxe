<?php

declare(strict_types=1);

namespace App\Missions\Actions;

use App\Missions\Mechanics\MissionGoalChecker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Shared\Enums\MissionGoal;
use Shared\Enums\MissionKind;
use Shared\Models\User;
use Shared\Models\UserMission;

/**
 * @phpstan-import-type MissionContext from MissionGoalChecker
 */
final class AdvanceMissionsAction
{
    private User $user;

    private MissionGoal $goal;

    /** @var MissionContext */
    private array $context;

    private int $amount;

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
        }

        $mission->save();
    }

    private function isReachGoal(): bool
    {
        return in_array($this->goal, [MissionGoal::REACH_LEVEL, MissionGoal::REACH_BOOST], true);
    }
}

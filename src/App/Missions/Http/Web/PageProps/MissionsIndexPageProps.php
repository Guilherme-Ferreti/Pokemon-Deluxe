<?php

declare(strict_types=1);

namespace App\Missions\Http\Web\PageProps;

use App\Missions\Mechanics\MissionStreakCalculator;
use App\Missions\Support\MissionRewardDescriber;
use Illuminate\Database\Eloquent\Collection;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Shared\Enums\MissionCategory;
use Shared\Enums\MissionKind;
use Shared\Models\User;
use Shared\Models\UserMission;

/**
 * @phpstan-type MissionProp array{id: string, difficulty: string|null, description: string, progress: int, target: int, isCompleted: bool, isClaimed: bool, reward: array{money: int, items: list<array{name: string, sprite: string|null}>}}
 * @phpstan-type AchievementGroupProp array{category: string, label: string, completedCount: int, achievements: array<int, MissionProp>}
 */
final class MissionsIndexPageProps implements ProvidesInertiaProperties
{
    /**
     * @param  Collection<int, UserMission>  $todaysDailies
     */
    public function __construct(private readonly Collection $todaysDailies) {}

    /**
     * @return array<string, mixed>
     */
    public function toInertiaProperties(RenderContext $context): array
    {
        return [
            'dailies'           => fn () => $this->todaysDailies->map($this->toMissionProp(...))->values()->all(),
            'streakBonuses'     => $this->getStreakBonusesProp(...),
            'achievementGroups' => $this->getAchievementGroupsProp(...),
            'resetsAt'          => today()->addDay()->toIso8601String(),
            'streak'            => new MissionStreakCalculator()->shownStreak($this->user()),
            'streakBonusEvery'  => (int) config('game.missions.streak_bonus_every'),
            'isRerollUsed'      => $this->user()->last_reroll_on?->isToday() === true,
            'maxStack'          => (int) config('game.inventory.max_stack'),
        ];
    }

    /**
     * @return array<int, MissionProp>
     */
    private function getStreakBonusesProp(): array
    {
        return UserMission::query()
            ->whereBelongsTo($this->user())
            ->where('kind', MissionKind::STREAK_BONUS)
            ->whereNull('claimed_at')
            ->orderBy('created_at')
            ->get()
            ->map($this->toMissionProp(...))
            ->values()
            ->all();
    }

    /**
     * @return array<int, AchievementGroupProp>
     */
    private function getAchievementGroupsProp(): array
    {
        $achievementMissions = UserMission::query()
            ->whereBelongsTo($this->user())
            ->where('kind', MissionKind::ACHIEVEMENT)
            ->with('achievement')
            ->get();

        $groups = [];

        foreach (MissionCategory::cases() as $category) {
            $categoryMissions = $achievementMissions
                ->filter(fn (UserMission $mission): bool => $mission->achievement?->category === $category)
                ->sortBy([
                    fn (UserMission $first, UserMission $second): int => ($first->claimed_at !== null) <=> ($second->claimed_at !== null),
                    fn (UserMission $first, UserMission $second): int => $first->achievement?->sort_order <=> $second->achievement?->sort_order,
                ]);

            if ($categoryMissions->isEmpty()) {
                continue;
            }

            $groups[] = [
                'category'       => $category->value,
                'label'          => $category->label(),
                'completedCount' => $categoryMissions->filter(fn (UserMission $mission): bool => $mission->isCompleted())->count(),
                'achievements'   => $categoryMissions->map($this->toMissionProp(...))->values()->all(),
            ];
        }

        return $groups;
    }

    /**
     * @return MissionProp
     */
    private function toMissionProp(UserMission $mission): array
    {
        return [
            'id'          => $mission->id,
            'difficulty'  => $mission->difficulty?->value,
            'description' => $mission->description,
            'progress'    => $mission->progress,
            'target'      => $mission->target,
            'isCompleted' => $mission->isCompleted(),
            'isClaimed'   => $mission->claimed_at !== null,
            'reward'      => [
                'money' => $mission->reward->money,
                'items' => new MissionRewardDescriber()->items($mission->reward),
            ],
        ];
    }

    private function user(): User
    {
        return currentUser();
    }
}

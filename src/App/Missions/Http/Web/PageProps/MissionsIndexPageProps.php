<?php

declare(strict_types=1);

namespace App\Missions\Http\Web\PageProps;

use App\Missions\Mechanics\MissionStreakCalculator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use LogicException;
use Shared\Enums\InventoryItemType;
use Shared\Enums\MissionKind;
use Shared\Helpers\ItemHelper;
use Shared\Models\EvolutionItem;
use Shared\Models\Move;
use Shared\Models\Pokeball;
use Shared\Models\SpecialItem;
use Shared\Models\User;
use Shared\Models\UserMission;
use Shared\ValueObjects\MissionRewardItem;

/**
 * @phpstan-type MissionProp array{id: string, difficulty: string|null, description: string, progress: int, target: int, isCompleted: bool, isClaimed: bool, reward: array{money: int, items: list<array{name: string, sprite: string|null}>}}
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
            'dailies'          => fn () => $this->todaysDailies->map($this->toMissionProp(...))->values()->all(),
            'streakBonuses'    => $this->getStreakBonusesProp(...),
            'resetsAt'         => today()->addDay()->toIso8601String(),
            'streak'           => new MissionStreakCalculator()->shownStreak($this->user()),
            'streakBonusEvery' => (int) config('game.missions.streak_bonus_every'),
            'isRerollUsed'     => $this->user()->last_reroll_on?->isToday() === true,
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
                'items' => array_map($this->toRewardItemProp(...), $mission->reward->items),
            ],
        ];
    }

    /**
     * @return array{name: string, sprite: string|null}
     */
    private function toRewardItemProp(MissionRewardItem $rewardItem): array
    {
        if ($rewardItem->randomPool !== null) {
            $poolName = lcfirst($rewardItem->randomPool->label());

            return [
                'name'   => $rewardItem->quantity === 1 ? "a {$poolName}" : number_format($rewardItem->quantity) . ' ' . Str::plural($poolName),
                'sprite' => null,
            ];
        }

        $item = $this->findItem($rewardItem);

        return [
            'name'   => number_format($rewardItem->quantity) . ' ' . ItemHelper::name($item, $rewardItem->quantity),
            'sprite' => $item instanceof Move ? $item->tmSprite() : $item->sprite,
        ];
    }

    private function findItem(MissionRewardItem $rewardItem): EvolutionItem|Pokeball|Move|SpecialItem
    {
        $query = match ($rewardItem->itemType) {
            InventoryItemType::POKEBALL       => Pokeball::query(),
            InventoryItemType::EVOLUTION_ITEM => EvolutionItem::query(),
            InventoryItemType::TM             => Move::query(),
            InventoryItemType::SPECIAL_ITEM   => SpecialItem::query(),
            null                              => throw new LogicException('A random reward item has no item to show.'),
        };

        return $query->where('slug', $rewardItem->slug)->firstOrFail();
    }

    private function user(): User
    {
        return currentUser();
    }
}

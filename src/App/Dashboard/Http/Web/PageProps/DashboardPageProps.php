<?php

declare(strict_types=1);

namespace App\Dashboard\Http\Web\PageProps;

use App\Dashboard\Support\WaitingItemsDescriber;
use App\Missions\Mechanics\MissionStreakCalculator;
use App\Social\Queries\LatestCapturesQuery;
use App\Social\Support\CaptureFeedDescriber;
use App\Trading\Queries\RecentTradesQuery;
use App\Trading\Support\RecentTradeDescriber;
use Illuminate\Database\Eloquent\Collection;
use Inertia\Inertia;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Shared\Models\UserMission;

/**
 * @phpstan-type DailyMissionProp array{id: string, difficulty: string|null, description: string, progress: int, target: int, isCompleted: bool}
 */
final readonly class DashboardPageProps implements ProvidesInertiaProperties
{
    /**
     * @param  Collection<int, UserMission>  $todaysDailies
     */
    public function __construct(private Collection $todaysDailies) {}

    /**
     * @return array<string, mixed>
     */
    public function toInertiaProperties(RenderContext $context): array
    {
        return [
            'waitingItems'  => fn () => new WaitingItemsDescriber()->describe(currentUser()),
            'dailyMissions' => fn () => [
                'missions' => array_values($this->todaysDailies->map($this->toDailyMissionProp(...))->all()),
                'resetsAt' => today()->addDay()->toIso8601String(),
                'streak'   => new MissionStreakCalculator()->shownStreak(currentUser()),
            ],
            'latestCaptures' => Inertia::defer(fn () => array_values(new LatestCapturesQuery()
                ->handle()
                ->limit((int) config('game.dashboard.latest_captures'))
                ->get()
                ->map(new CaptureFeedDescriber()->describe(...))
                ->all())),
            'recentTrades' => Inertia::defer(fn () => array_values(new RecentTradesQuery()
                ->handle()
                ->limit((int) config('game.dashboard.recent_trades'))
                ->get()
                ->map(new RecentTradeDescriber()->describe(...))
                ->all())),
        ];
    }

    /**
     * @return DailyMissionProp
     */
    private function toDailyMissionProp(UserMission $mission): array
    {
        return [
            'id'          => $mission->id,
            'difficulty'  => $mission->difficulty?->value,
            'description' => $mission->description,
            'progress'    => $mission->progress,
            'target'      => $mission->target,
            'isCompleted' => $mission->isCompleted(),
        ];
    }
}

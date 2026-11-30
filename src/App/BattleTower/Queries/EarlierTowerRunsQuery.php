<?php

declare(strict_types=1);

namespace App\BattleTower\Queries;

use Illuminate\Database\Eloquent\Builder;
use Shared\Models\TowerRun;

final class EarlierTowerRunsQuery
{
    /**
     * @return Builder<TowerRun>
     */
    public function handle(TowerRun $run): Builder
    {
        return TowerRun::query()
            ->where('user_id', $run->user_id)
            ->whereKeyNot($run->id)
            ->where('created_at', '<', $run->created_at);
    }
}

<?php

declare(strict_types=1);

namespace App\BattleTower\Queries;

use Illuminate\Database\Eloquent\Builder;
use Shared\Models\TowerRun;
use Shared\Models\User;

final class ActiveTowerRunQuery
{
    /**
     * @return Builder<TowerRun>
     */
    public function handle(User $user): Builder
    {
        return TowerRun::query()
            ->whereBelongsTo($user)
            ->active();
    }
}

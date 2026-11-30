<?php

declare(strict_types=1);

namespace App\Trainers\Queries;

use Illuminate\Database\Eloquent\Builder;
use Shared\Enums\Region;
use Shared\Enums\TrainerRole;
use Shared\Models\TrainerVictory;
use Shared\Models\User;

final class BadgesQuery
{
    /**
     * @return Builder<TrainerVictory>
     */
    public function handle(User $user, Region $region): Builder
    {
        return TrainerVictory::query()
            ->whereBelongsTo($user)
            ->whereHas('trainer', fn (Builder $query) => $query
                ->where('role', TrainerRole::GYM_LEADER)
                ->where('region', $region));
    }
}

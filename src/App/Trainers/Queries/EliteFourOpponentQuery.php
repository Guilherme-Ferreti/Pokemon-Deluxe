<?php

declare(strict_types=1);

namespace App\Trainers\Queries;

use Illuminate\Database\Eloquent\Builder;
use Shared\Enums\Region;
use Shared\Enums\TrainerRole;
use Shared\Models\EliteFourRun;
use Shared\Models\Trainer;

final class EliteFourOpponentQuery
{
    /**
     * @return Builder<Trainer>
     */
    public function handle(Region $region, int $stage): Builder
    {
        $query = Trainer::query()->where('region', $region);

        if ($stage === EliteFourRun::CHAMPION_STAGE) {
            return $query->where('role', TrainerRole::CHAMPION);
        }

        return $query->where('role', TrainerRole::ELITE_FOUR)->where('position', $stage);
    }
}

<?php

declare(strict_types=1);

namespace App\Missions\Queries;

use Illuminate\Database\Eloquent\Builder;
use Shared\Enums\MissionKind;
use Shared\Models\User;
use Shared\Models\UserMission;

final class ClaimableMissionsQuery
{
    /**
     * @return Builder<UserMission>
     */
    public function handle(User $user): Builder
    {
        return UserMission::query()
            ->whereBelongsTo($user)
            ->whereNotNull('completed_at')
            ->whereNull('claimed_at')
            ->where(fn (Builder $query) => $query
                ->where('kind', '!=', MissionKind::DAILY)
                ->orWhereDate('date', today()));
    }
}

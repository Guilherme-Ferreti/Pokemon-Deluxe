<?php

declare(strict_types=1);

namespace App\Trainers\Actions;

use App\Trainers\Exceptions\BadgesMissingException;
use App\Trainers\Exceptions\EliteFourRunAlreadyActiveException;
use App\Trainers\Queries\BadgesQuery;
use Illuminate\Support\Facades\DB;
use Shared\Enums\EliteFourRunStatus;
use Shared\Enums\Region;
use Shared\Enums\TrainerRole;
use Shared\Models\EliteFourRun;
use Shared\Models\Trainer;
use Shared\Models\User;

final class StartEliteFourRunAction
{
    private User $user;

    private Region $region;

    private ?EliteFourRun $activeRun = null;

    public function handle(User $user, Region $region): EliteFourRun
    {
        $this->user   = $user;
        $this->region = $region;

        return DB::transaction(function (): EliteFourRun {
            User::query()->whereKey($this->user->id)->lockForUpdate()->firstOrFail();

            $this->loadActiveRun();

            $this->ensureNoRunIsActive();
            $this->ensureAllBadgesAreEarned();

            return EliteFourRun::query()->create([
                'user_id' => $this->user->id,
                'region'  => $this->region,
                'stage'   => 1,
                'status'  => EliteFourRunStatus::ACTIVE,
            ]);
        });
    }

    private function loadActiveRun(): void
    {
        $this->activeRun = $this->user->eliteFourRuns()->active()->first();
    }

    private function ensureNoRunIsActive(): void
    {
        throw_if($this->activeRun !== null, fn () => new EliteFourRunAlreadyActiveException($this->activeRun->region));
    }

    private function ensureAllBadgesAreEarned(): void
    {
        $gymCount = Trainer::query()->where('region', $this->region)->where('role', TrainerRole::GYM_LEADER)->count();

        $badgeCount = new BadgesQuery()->handle($this->user, $this->region)->count();

        throw_if($gymCount === 0 || $badgeCount < $gymCount, fn () => new BadgesMissingException($this->region));
    }
}

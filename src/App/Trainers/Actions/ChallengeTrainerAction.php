<?php

declare(strict_types=1);

namespace App\Trainers\Actions;

use App\Battle\Actions\StartTrainerBattleAction;
use App\Trainers\Exceptions\TrainerNotChallengeableException;
use Shared\Enums\BattleType;
use Shared\Enums\TrainerRole;
use Shared\Models\Battle;
use Shared\Models\Trainer;
use Shared\Models\User;

final class ChallengeTrainerAction
{
    private Trainer $trainer;

    public function handle(User $user, Trainer $trainer): Battle
    {
        $this->trainer = $trainer;

        $this->ensureTrainerIsChallengeable();

        return new StartTrainerBattleAction()->handle(
            user: $user,
            type: BattleType::TRAINER,
            opponentTeam: $this->trainer->team()->with('species')->get()->all(),
            trainer: $this->trainer,
        );
    }

    private function ensureTrainerIsChallengeable(): void
    {
        throw_if($this->trainer->role !== TrainerRole::TRAINER, TrainerNotChallengeableException::class);
    }
}

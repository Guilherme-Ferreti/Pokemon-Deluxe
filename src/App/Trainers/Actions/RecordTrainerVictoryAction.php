<?php

declare(strict_types=1);

namespace App\Trainers\Actions;

use Shared\Models\Trainer;
use Shared\Models\TrainerVictory;
use Shared\Models\User;

final class RecordTrainerVictoryAction
{
    public function handle(User $user, Trainer $trainer): bool
    {
        $victory = TrainerVictory::query()->firstOrCreate(
            ['user_id' => $user->id, 'trainer_id' => $trainer->id],
            ['wins' => 0, 'first_won_at' => now()],
        );

        $victory->increment('wins');

        return $victory->wasRecentlyCreated;
    }
}

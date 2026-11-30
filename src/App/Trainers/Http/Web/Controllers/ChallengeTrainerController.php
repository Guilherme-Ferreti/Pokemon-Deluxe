<?php

declare(strict_types=1);

namespace App\Trainers\Http\Web\Controllers;

use App\Trainers\Actions\ChallengeTrainerAction;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;
use Shared\Models\Trainer;

final class ChallengeTrainerController extends Controller
{
    public function __invoke(Trainer $trainer): RedirectResponse
    {
        new ChallengeTrainerAction()->handle(currentUser(), $trainer);

        return to_route('battle.web.show');
    }
}

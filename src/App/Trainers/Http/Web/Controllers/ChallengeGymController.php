<?php

declare(strict_types=1);

namespace App\Trainers\Http\Web\Controllers;

use App\Trainers\Actions\ChallengeGymAction;
use App\Trainers\Http\Web\Requests\ChallengeGymRequest;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;
use Shared\Models\Trainer;

final class ChallengeGymController extends Controller
{
    public function __invoke(ChallengeGymRequest $request, Trainer $trainer): RedirectResponse
    {
        /** @var list<string> $pokemonIds */
        $pokemonIds = $request->validated('pokemonIds');

        new ChallengeGymAction()->handle(currentUser(), $trainer, $pokemonIds);

        return to_route('battle.web.show');
    }
}

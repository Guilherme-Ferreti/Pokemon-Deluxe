<?php

declare(strict_types=1);

namespace App\BattleTower\Http\Web\Controllers;

use App\BattleTower\Actions\StartTowerRunAction;
use App\BattleTower\Http\Web\Requests\StartTowerRunRequest;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;

final class StartTowerRunController extends Controller
{
    public function __invoke(StartTowerRunRequest $request): RedirectResponse
    {
        /** @var list<string> $pokemonIds */
        $pokemonIds = $request->validated('pokemonIds');

        new StartTowerRunAction()->handle(currentUser(), $pokemonIds);

        return to_route('battle-tower.web.index');
    }
}

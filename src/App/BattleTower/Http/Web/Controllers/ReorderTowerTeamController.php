<?php

declare(strict_types=1);

namespace App\BattleTower\Http\Web\Controllers;

use App\BattleTower\Actions\ReorderTowerTeamAction;
use App\BattleTower\Exceptions\TowerRunNotActiveException;
use App\BattleTower\Http\Web\Requests\ReorderTowerTeamRequest;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;

final class ReorderTowerTeamController extends Controller
{
    public function __invoke(ReorderTowerTeamRequest $request): RedirectResponse
    {
        $run = currentUser()->towerRuns()->active()->first() ?? throw new TowerRunNotActiveException;

        /** @var list<string> $pokemonIds */
        $pokemonIds = $request->validated('pokemonIds');

        new ReorderTowerTeamAction()->handle($run, $pokemonIds);

        return to_route('battle-tower.web.index');
    }
}

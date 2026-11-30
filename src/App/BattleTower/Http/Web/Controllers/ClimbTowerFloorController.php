<?php

declare(strict_types=1);

namespace App\BattleTower\Http\Web\Controllers;

use App\BattleTower\Actions\ClimbTowerFloorAction;
use App\BattleTower\Exceptions\TowerRunNotActiveException;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;

final class ClimbTowerFloorController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        $run = currentUser()->towerRuns()->active()->first() ?? throw new TowerRunNotActiveException;

        new ClimbTowerFloorAction()->handle($run);

        return to_route('battle.web.show');
    }
}

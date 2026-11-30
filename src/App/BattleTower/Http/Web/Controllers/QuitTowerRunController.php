<?php

declare(strict_types=1);

namespace App\BattleTower\Http\Web\Controllers;

use App\BattleTower\Actions\QuitTowerRunAction;
use App\BattleTower\Exceptions\TowerRunNotActiveException;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;

final class QuitTowerRunController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        $run = currentUser()->towerRuns()->active()->first() ?? throw new TowerRunNotActiveException;

        new QuitTowerRunAction()->handle($run);

        return to_route('battle-tower.web.index');
    }
}

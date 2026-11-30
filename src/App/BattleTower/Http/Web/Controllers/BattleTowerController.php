<?php

declare(strict_types=1);

namespace App\BattleTower\Http\Web\Controllers;

use App\BattleTower\Http\Web\PageProps\BattleTowerIndexPageProps;
use Inertia\Response;
use Shared\Base\Controller;

final class BattleTowerController extends Controller
{
    public function index(): Response
    {
        return inertia('BattleTower::Tower/Index')->with(new BattleTowerIndexPageProps);
    }
}

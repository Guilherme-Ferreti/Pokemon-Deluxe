<?php

declare(strict_types=1);

namespace App\Missions\Http\Web\Controllers;

use App\Missions\Actions\EnsureDailyMissionsAction;
use App\Missions\Http\Web\PageProps\MissionsIndexPageProps;
use Inertia\Response;
use Shared\Base\Controller;

final class MissionsController extends Controller
{
    public function index(): Response
    {
        $todaysDailies = new EnsureDailyMissionsAction()->handle(currentUser());

        return inertia('Missions::Missions/Index')->with(new MissionsIndexPageProps($todaysDailies));
    }
}

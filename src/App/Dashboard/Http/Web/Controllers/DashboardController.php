<?php

declare(strict_types=1);

namespace App\Dashboard\Http\Web\Controllers;

use App\Dashboard\Http\Web\PageProps\DashboardPageProps;
use App\Missions\Actions\EnsureDailyMissionsAction;
use Inertia\Response;
use Shared\Base\Controller;

final class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $todaysDailies = new EnsureDailyMissionsAction()->handle(currentUser());

        return inertia('Dashboard::Dashboard')->with(new DashboardPageProps($todaysDailies));
    }
}

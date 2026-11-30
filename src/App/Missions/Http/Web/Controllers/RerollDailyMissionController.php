<?php

declare(strict_types=1);

namespace App\Missions\Http\Web\Controllers;

use App\Missions\Actions\RerollDailyMissionAction;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;
use Shared\Helpers\ToastHelper;

final class RerollDailyMissionController extends Controller
{
    public function __invoke(string $userMission): RedirectResponse
    {
        $ownedMission = currentUser()->missions()->findOrFail($userMission);

        $rerolledMission = new RerollDailyMissionAction()->handle($ownedMission);

        ToastHelper::success('Mission rerolled', "Your new mission: {$rerolledMission->description}.");

        return back();
    }
}

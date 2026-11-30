<?php

declare(strict_types=1);

namespace App\Missions\Http\Web\Controllers;

use App\Missions\Actions\ClaimMissionAction;
use App\Missions\Exceptions\RewardOverflowException;
use App\Missions\Http\Web\Requests\ClaimMissionRequest;
use App\Missions\Support\MissionRewardDescriber;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Shared\Base\Controller;
use Shared\Helpers\ToastHelper;

final class ClaimMissionController extends Controller
{
    public function __invoke(ClaimMissionRequest $request, string $userMission): RedirectResponse
    {
        $ownedMission = currentUser()->missions()->findOrFail($userMission);

        try {
            $givenReward = new ClaimMissionAction()->handle($ownedMission, $request->boolean('acceptOverflow'));
        } catch (RewardOverflowException $exception) {
            Inertia::flash('rewardOverflow', [
                'missionId'        => $ownedMission->id,
                'overflowingItems' => $exception->overflowingItems,
            ]);

            return back();
        }

        ToastHelper::success('Reward claimed', 'You got ' . new MissionRewardDescriber()->sentence($givenReward) . '.');

        return back();
    }
}

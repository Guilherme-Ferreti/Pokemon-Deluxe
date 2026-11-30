<?php

declare(strict_types=1);

namespace App\Trainers\Http\Web\Controllers;

use App\Trainers\Actions\QuitEliteFourRunAction;
use App\Trainers\Exceptions\EliteFourRunNotActiveException;
use App\Trainers\Queries\EliteFourOpponentQuery;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;
use Shared\Helpers\ToastHelper;

final class QuitEliteFourRunController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        $run = currentUser()->eliteFourRuns()->active()->first() ?? throw new EliteFourRunNotActiveException;

        new QuitEliteFourRunAction()->handle($run);

        $firstMember = new EliteFourOpponentQuery()->handle($run->region, stage: 1)->first();

        ToastHelper::success('Elite Four quit', "Your {$run->region->label()} Elite Four run is over. Next time you start again from {$firstMember?->name}.");

        return to_route('trainers.web.gyms.index', ['region' => $run->region]);
    }
}

<?php

declare(strict_types=1);

namespace App\Trainers\Http\Web\Controllers;

use App\Trainers\Actions\ContinueEliteFourRunAction;
use App\Trainers\Actions\StartEliteFourRunAction;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;
use Shared\Enums\Region;

final class StartEliteFourRunController extends Controller
{
    public function __invoke(Region $region): RedirectResponse
    {
        $run = new StartEliteFourRunAction()->handle(currentUser(), $region);

        new ContinueEliteFourRunAction()->handle($run);

        return to_route('battle.web.show');
    }
}

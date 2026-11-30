<?php

declare(strict_types=1);

namespace App\Trainers\Http\Web\Controllers;

use App\Trainers\Actions\ContinueEliteFourRunAction;
use App\Trainers\Exceptions\EliteFourRunNotActiveException;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;

final class ContinueEliteFourRunController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        $run = currentUser()->eliteFourRuns()->active()->first() ?? throw new EliteFourRunNotActiveException;

        new ContinueEliteFourRunAction()->handle($run);

        return to_route('battle.web.show');
    }
}

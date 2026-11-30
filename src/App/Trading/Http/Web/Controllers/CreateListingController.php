<?php

declare(strict_types=1);

namespace App\Trading\Http\Web\Controllers;

use App\Trading\Actions\CreateListingAction;
use App\Trading\Http\Web\Requests\CreateListingRequest;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;
use Shared\Helpers\ToastHelper;

final class CreateListingController extends Controller
{
    public function __invoke(CreateListingRequest $request): RedirectResponse
    {
        $user    = currentUser();
        $pokemon = $user->pokemon()->findOrFail($request->string('pokemonId')->value());

        new CreateListingAction()->handle($user, $pokemon, $request->validated('lookingFor'));

        ToastHelper::success('Listed', "{$pokemon->getDisplayName()} is on the trade market.");

        return to_route('trading.web.index');
    }
}

<?php

declare(strict_types=1);

namespace App\Inventory\Http\Web\Controllers;

use App\Inventory\Actions\SetXpShareAction;
use App\Inventory\Http\Web\Requests\SetXpShareRequest;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;
use Shared\Helpers\ToastHelper;

final class SetXpShareController extends Controller
{
    public function __invoke(SetXpShareRequest $request): RedirectResponse
    {
        $isEnabled = $request->boolean('isEnabled');

        new SetXpShareAction()->handle(currentUser(), $isEnabled);

        if ($isEnabled) {
            ToastHelper::success('XP Share on', "Party Pokémon that don't fight now get half the XP from each battle.");
        } else {
            ToastHelper::success('XP Share off', 'Only the Pokémon that fight get XP from now on.');
        }

        return back();
    }
}

<?php

declare(strict_types=1);

namespace App\Trading\Http\Web\Controllers;

use App\Trading\Actions\AcceptOfferAction;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;
use Shared\Helpers\ToastHelper;
use Shared\Models\TradeOffer;

final class AcceptOfferController extends Controller
{
    public function __invoke(string $offer): RedirectResponse
    {
        $receivedOffer = TradeOffer::query()
            ->whereRelation('listing', 'user_id', currentUser()->id)
            ->with(['user:id,name', 'listing.pokemon.species'])
            ->findOrFail($offer);

        new AcceptOfferAction()->handle($receivedOffer);

        ToastHelper::success('Traded!', "You traded {$receivedOffer->listing->pokemon->getDisplayName()} to {$receivedOffer->user->name}.");

        return back();
    }
}

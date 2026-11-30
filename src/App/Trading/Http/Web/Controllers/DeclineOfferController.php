<?php

declare(strict_types=1);

namespace App\Trading\Http\Web\Controllers;

use App\Trading\Actions\DeclineOfferAction;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;
use Shared\Helpers\ToastHelper;
use Shared\Models\TradeOffer;

final class DeclineOfferController extends Controller
{
    public function __invoke(string $offer): RedirectResponse
    {
        $receivedOffer = TradeOffer::query()
            ->whereRelation('listing', 'user_id', currentUser()->id)
            ->with('user:id,name')
            ->findOrFail($offer);

        new DeclineOfferAction()->handle($receivedOffer);

        ToastHelper::success('Offer declined', "{$receivedOffer->user->name}'s offer went back to them.");

        return back();
    }
}

<?php

declare(strict_types=1);

namespace App\Trading\Http\Web\Controllers;

use App\Trading\Actions\WithdrawOfferAction;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;
use Shared\Helpers\ToastHelper;

final class WithdrawOfferController extends Controller
{
    public function __invoke(string $offer): RedirectResponse
    {
        $ownOffer = currentUser()->tradeOffers()->findOrFail($offer);

        new WithdrawOfferAction()->handle($ownOffer);

        ToastHelper::success('Offer withdrawn', 'Your Pokémon and items are back with you.');

        return back();
    }
}

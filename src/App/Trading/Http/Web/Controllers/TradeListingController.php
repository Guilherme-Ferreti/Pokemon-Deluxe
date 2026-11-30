<?php

declare(strict_types=1);

namespace App\Trading\Http\Web\Controllers;

use App\Trading\Actions\CancelListingAction;
use App\Trading\Http\Web\PageProps\TradeListingShowPageProps;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Shared\Base\Controller;
use Shared\Helpers\ToastHelper;
use Shared\Models\TradeListing;

final class TradeListingController extends Controller
{
    public function show(TradeListing $listing): Response
    {
        return inertia('Trading::Listing/Show')->with(new TradeListingShowPageProps($listing));
    }

    public function destroy(string $listing): RedirectResponse
    {
        $ownListing = currentUser()->tradeListings()->with('pokemon.species')->findOrFail($listing);

        new CancelListingAction()->handle($ownListing);

        ToastHelper::success('Listing cancelled', "{$ownListing->pokemon->getDisplayName()} is back in your Box.");

        return back();
    }
}

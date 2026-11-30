<?php

declare(strict_types=1);

namespace App\Trading\Http\Web\Controllers;

use App\Trading\Actions\MakeOfferAction;
use App\Trading\Http\Web\Requests\MakeOfferRequest;
use App\Trading\ValueObjects\OfferedItem;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;
use Shared\Helpers\ToastHelper;
use Shared\Models\InventoryItem;
use Shared\Models\TradeListing;

final class MakeOfferController extends Controller
{
    public function __invoke(MakeOfferRequest $request, TradeListing $listing): RedirectResponse
    {
        $user = currentUser();

        /** @var list<string> $pokemonIds */
        $pokemonIds = $request->validated('pokemonIds');

        /** @var list<array{inventoryItemId: string, quantity: int|string}> $requestedItems */
        $requestedItems = $request->validated('items');

        $inventoryItems = $user->inventoryItems()
            ->with('item')
            ->findMany(array_column($requestedItems, 'inventoryItemId'))
            ->keyBy('id');

        abort_if($inventoryItems->count() !== count($requestedItems), 404);

        $quantities = array_column($requestedItems, 'quantity', 'inventoryItemId');

        $offeredItems = array_values($inventoryItems
            ->map(fn (InventoryItem $inventoryItem) => new OfferedItem($inventoryItem->item, (int) $quantities[$inventoryItem->id]))
            ->all());

        new MakeOfferAction()->handle($user, $listing, $pokemonIds, $offeredItems);

        ToastHelper::success('Offer sent', "{$listing->user->name} will see your offer.");

        return back();
    }
}

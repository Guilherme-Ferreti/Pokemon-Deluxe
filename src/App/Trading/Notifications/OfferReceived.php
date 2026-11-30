<?php

declare(strict_types=1);

namespace App\Trading\Notifications;

use Shared\Base\GameNotification;
use Shared\Models\TradeOffer;

final class OfferReceived extends GameNotification
{
    public function __construct(private readonly TradeOffer $offer) {}

    public function message(): string
    {
        return "{$this->offer->user->name} made an offer on your {$this->offer->listing->pokemon->getDisplayName()}";
    }

    public function routeName(): string
    {
        return 'trading.web.listings.show';
    }

    /**
     * @return array<string, mixed>
     */
    public function routeParameters(): array
    {
        return ['listing' => $this->offer->trade_listing_id];
    }
}

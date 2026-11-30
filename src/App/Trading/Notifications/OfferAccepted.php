<?php

declare(strict_types=1);

namespace App\Trading\Notifications;

use Shared\Base\GameNotification;
use Shared\Models\TradeOffer;

final class OfferAccepted extends GameNotification
{
    public function __construct(private readonly TradeOffer $offer) {}

    public function message(): string
    {
        return "{$this->offer->listing->user->name} accepted your offer for {$this->offer->listing->pokemon->getDisplayName()}";
    }

    public function routeName(): string
    {
        return 'trading.web.mine';
    }

    /**
     * @return array<string, mixed>
     */
    public function routeParameters(): array
    {
        return ['tab' => 'history'];
    }
}

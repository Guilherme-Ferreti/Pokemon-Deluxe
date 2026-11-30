<?php

declare(strict_types=1);

namespace App\Trading\Notifications;

use Shared\Base\GameNotification;
use Shared\Models\TradeOffer;

final class ListingTraded extends GameNotification
{
    public function __construct(private readonly TradeOffer $acceptedOffer) {}

    public function message(): string
    {
        return "Your {$this->acceptedOffer->listing->pokemon->getDisplayName()} was traded to {$this->acceptedOffer->user->name}";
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

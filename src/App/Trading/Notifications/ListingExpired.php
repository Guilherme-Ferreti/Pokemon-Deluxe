<?php

declare(strict_types=1);

namespace App\Trading\Notifications;

use Shared\Base\GameNotification;
use Shared\Models\TradeListing;

final class ListingExpired extends GameNotification
{
    public function __construct(private readonly TradeListing $listing) {}

    public function message(): string
    {
        return sprintf('Your %s listing expired. ₽ %s refunded.', $this->listing->pokemon->getDisplayName(), number_format($this->listing->fee));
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

<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Shared\Enums\OfferStatus;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;
use Shared\Models\User;

/**
 * @extends Factory<TradeOffer>
 */
final class TradeOfferFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trade_listing_id' => TradeListing::factory(),
            'user_id'          => User::factory(),
            'status'           => OfferStatus::PENDING,
        ];
    }

    public function withStatus(OfferStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}

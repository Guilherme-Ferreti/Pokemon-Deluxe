<?php

declare(strict_types=1);

namespace Database\Factories;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Shared\Enums\ListingStatus;
use Shared\Models\Pokemon;
use Shared\Models\TradeListing;
use Shared\Models\User;

/**
 * @extends Factory<TradeListing>
 */
final class TradeListingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'     => User::factory(),
            'pokemon_id'  => fn (array $attributes) => Pokemon::factory()->onTradeHold()->create(['user_id' => $attributes['user_id']]),
            'looking_for' => fake()->optional()->sentence(),
            'status'      => ListingStatus::OPEN,
            'fee'         => (int) config('game.trading.listing_fee'),
            'expires_at'  => now()->addDays((int) config('game.trading.listing_days')),
            'traded_at'   => null,
        ];
    }

    public function withStatus(ListingStatus $status): static
    {
        return $this->state([
            'status'    => $status,
            'traded_at' => $status === ListingStatus::TRADED ? now() : null,
        ]);
    }

    public function expiringAt(DateTimeInterface $expiresAt): static
    {
        return $this->state(['expires_at' => $expiresAt]);
    }
}

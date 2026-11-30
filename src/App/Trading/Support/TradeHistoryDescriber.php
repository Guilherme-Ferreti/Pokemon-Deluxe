<?php

declare(strict_types=1);

namespace App\Trading\Support;

use LogicException;
use Shared\Enums\ListingStatus;
use Shared\Enums\OfferStatus;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;

/**
 * @phpstan-import-type TextSegment from TradeOfferDescriber
 */
final readonly class TradeHistoryDescriber
{
    public function __construct(
        private TradeOfferDescriber $offerDescriber = new TradeOfferDescriber,
    ) {}

    /**
     * @return list<TextSegment>
     */
    public function describeListing(TradeListing $listing): array
    {
        $pokemonName = $listing->pokemon->getDisplayName();

        return match ($listing->status) {
            ListingStatus::TRADED => [
                $this->plain('You traded '),
                $this->strong($pokemonName),
                $this->plain(' to ' . ($listing->acceptedOffer->user->name ?? 'another player') . ' for '),
                ...($listing->acceptedOffer instanceof TradeOffer ? $this->offerDescriber->contentsSegments($listing->acceptedOffer) : []),
            ],
            ListingStatus::EXPIRED => [
                $this->plain('Your '),
                $this->strong($pokemonName),
                $this->plain(' listing expired; the ₽ ' . number_format($listing->fee) . ' fee was refunded'),
            ],
            ListingStatus::CANCELLED => [
                $this->plain('You cancelled your '),
                $this->strong($pokemonName),
                $this->plain(' listing'),
            ],
            ListingStatus::OPEN => throw new LogicException("Open listing [{$listing->id}] has no history."),
        };
    }

    /**
     * @return list<TextSegment>
     */
    public function describeOffer(TradeOffer $offer): array
    {
        $listing     = $offer->listing;
        $pokemonName = $listing->pokemon->getDisplayName();
        $sellerName  = $listing->user->name;
        $cameBack    = '; your Pokémon and items came back';

        return match ($offer->status) {
            OfferStatus::ACCEPTED => [
                $this->plain("{$sellerName} accepted your offer: you got "),
                $this->strong($pokemonName),
                $this->plain(' for '),
                ...$this->offerDescriber->contentsSegments($offer),
            ],
            OfferStatus::WITHDRAWN => [
                $this->plain('You withdrew your offer for '),
                $this->strong($pokemonName),
            ],
            OfferStatus::DECLINED => match ($listing->status) {
                ListingStatus::TRADED => [
                    $this->plain("{$sellerName} traded "),
                    $this->strong($pokemonName),
                    $this->plain(' for another offer' . $cameBack),
                ],
                ListingStatus::CANCELLED => [
                    $this->plain("{$sellerName} cancelled the "),
                    $this->strong($pokemonName),
                    $this->plain(' listing' . $cameBack),
                ],
                ListingStatus::EXPIRED => [
                    $this->plain('The '),
                    $this->strong($pokemonName),
                    $this->plain(' listing expired' . $cameBack),
                ],
                ListingStatus::OPEN => [
                    $this->plain("{$sellerName} declined your offer for "),
                    $this->strong($pokemonName),
                    $this->plain($cameBack),
                ],
            },
            OfferStatus::PENDING => throw new LogicException("Pending offer [{$offer->id}] has no history."),
        };
    }

    /**
     * @return TextSegment
     */
    private function plain(string $text): array
    {
        return ['text' => $text, 'isStrong' => false];
    }

    /**
     * @return TextSegment
     */
    private function strong(string $text): array
    {
        return ['text' => $text, 'isStrong' => true];
    }
}

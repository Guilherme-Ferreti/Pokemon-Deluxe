<?php

declare(strict_types=1);

namespace App\Trading\Http\Web\PageProps;

use App\Trading\Support\TradeCandidateDescriber;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Shared\Enums\ListingStatus;
use Shared\Enums\OfferStatus;
use Shared\Helpers\ItemHelper;
use Shared\Helpers\PokemonDetailsHelper;
use Shared\Models\Move;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;
use Shared\Models\TradeOfferItem;
use Shared\Models\User;

/**
 * @phpstan-import-type PokemonDetailsProp from PokemonDetailsHelper
 *
 * @phpstan-type OfferedItemProp array{name: string, sprite: string|null, quantity: int}
 * @phpstan-type OfferProp array{id: string, offererId: string, offererName: string, status: OfferStatus, madeAgo: string, isOwn: bool, pokemon: list<PokemonDetailsProp>, items: list<OfferedItemProp>}
 */
final readonly class TradeListingShowPageProps implements ProvidesInertiaProperties
{
    public function __construct(
        private TradeListing $listing,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toInertiaProperties(RenderContext $context): array
    {
        $viewer = currentUser();

        $this->listing->load(['user:id,name', ...array_map(fn (string $relation) => "pokemon.{$relation}", PokemonDetailsHelper::RELATIONS)]);

        return [
            'listing'           => fn () => $this->getListingProp($viewer),
            'offers'            => fn () => $this->getOffersProp($viewer),
            'pendingOfferCount' => fn () => $this->listing->offers()->pending()->count(),
            'canMakeOffer'      => fn () => $this->canMakeOffer($viewer),
            'offerLimits'       => [
                'maxPokemon' => (int) config('game.trading.max_offer_pokemon'),
                'maxItems'   => (int) config('game.trading.max_offer_items'),
            ],
            'offerablePokemon' => Inertia::optional(fn () => new TradeCandidateDescriber()->describePokemon($viewer, $this->offerableSearch($context->request))),
            'offerableItems'   => Inertia::optional(fn () => new TradeCandidateDescriber()->describeItems($viewer)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getListingProp(User $viewer): array
    {
        $acceptedOffer = $this->listing->status === ListingStatus::TRADED
            ? $this->listing->acceptedOffer()->with('user:id,name')->first()
            : null;

        return [
            'id'         => $this->listing->id,
            'status'     => $this->listing->status,
            'pokemon'    => PokemonDetailsHelper::toProp($this->listing->pokemon),
            'sellerId'   => $this->listing->user_id,
            'sellerName' => $this->listing->user->name,
            'lookingFor' => $this->listing->looking_for,
            'fee'        => $this->listing->fee,
            'isSeller'   => $this->listing->user_id === $viewer->id,
            'timeLeft'   => $this->listing->status === ListingStatus::OPEN
                ? now()->diffForHumans($this->listing->expires_at, CarbonInterface::DIFF_ABSOLUTE)
                : null,
            'tradedToId' => $acceptedOffer?->user_id,
            'tradedTo'   => $acceptedOffer?->user->name,
            'tradedOn'   => $this->listing->traded_at?->format('j M Y'),
        ];
    }

    /**
     * @return list<OfferProp>
     */
    private function getOffersProp(User $viewer): array
    {
        $isSeller = $this->listing->user_id === $viewer->id;

        $offers = $this->listing->offers()
            ->when(
                $this->listing->status === ListingStatus::TRADED,
                fn (Builder $query) => $query->where('status', OfferStatus::ACCEPTED),
                fn (Builder $query) => $query
                    ->where('status', OfferStatus::PENDING)
                    ->when(! $isSeller, fn (Builder $query) => $query->where('user_id', $viewer->id)),
            )
            ->with([
                'user:id,name',
                'items.item',
                ...array_map(fn (string $relation) => "pokemon.{$relation}", PokemonDetailsHelper::RELATIONS),
            ])
            ->latest()
            ->orderBy('id')
            ->get();

        return array_values($offers->map(fn (TradeOffer $offer) => [
            'id'          => $offer->id,
            'offererId'   => $offer->user_id,
            'offererName' => $offer->user->name,
            'status'      => $offer->status,
            'madeAgo'     => $offer->created_at?->diffForHumans(['options' => CarbonInterface::JUST_NOW | CarbonInterface::ONE_DAY_WORDS]) ?? '',
            'isOwn'       => $offer->user_id === $viewer->id,
            'pokemon'     => array_values($offer->pokemon->map(PokemonDetailsHelper::toProp(...))->all()),
            'items'       => array_values($offer->items->map(fn (TradeOfferItem $offerItem) => [
                'name'     => ItemHelper::name($offerItem->item),
                'sprite'   => $offerItem->item instanceof Move ? $offerItem->item->tmSprite() : $offerItem->item->sprite,
                'quantity' => $offerItem->quantity,
            ])->all()),
        ])->all());
    }

    private function canMakeOffer(User $viewer): bool
    {
        return $this->listing->status === ListingStatus::OPEN
            && $this->listing->user_id !== $viewer->id
            && ! $this->listing->offers()->pending()->where('user_id', $viewer->id)->exists();
    }

    private function offerableSearch(Request $request): ?string
    {
        $search = $request->string('offerableSearch')->trim()->value();

        return $search === '' ? null : $search;
    }
}

<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Inventory\Actions\AddInventoryItemAction;
use App\Trading\Actions\AcceptOfferAction;
use App\Trading\Actions\CancelListingAction;
use App\Trading\Actions\CreateListingAction;
use App\Trading\Actions\DeclineOfferAction;
use App\Trading\Actions\ExpireListingAction;
use App\Trading\Actions\MakeOfferAction;
use App\Trading\Actions\WithdrawOfferAction;
use App\Trading\ValueObjects\OfferedItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Shared\Base\DomainException;
use Shared\Enums\OfferStatus;
use Shared\Models\EvolutionItem;
use Shared\Models\InventoryItem;
use Shared\Models\Move;
use Shared\Models\Pokeball;
use Shared\Models\Pokemon;
use Shared\Models\SpecialItem;
use Shared\Models\Species;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;
use Shared\Models\User;

final class TradingSeeder extends Seeder
{
    private const array TRADER_NAMES = [
        'Misty', 'Brock', 'Gary', 'Erika', 'Sabrina', 'Koga', 'Blaine', 'Lorelei',
        'Bruno', 'Agatha', 'Lance', 'Bugsy', 'Whitney', 'Morty', 'Jasmine', 'Clair',
    ];

    private const array LOOKING_FOR = [
        'Shiny Dragon types or boost stones',
        'Any Water type above level 50',
        'Boost stones, lots of them',
        'Legendaries only, please',
        'A strong Fire type for my team',
        'TMs or evolution stones',
        'Something shiny, any species',
        null,
        null,
    ];

    private const int LISTINGS_PER_TRADER = 3;

    private const int BOX_POKEMON_PER_TRADER = 12;

    /** @var EloquentCollection<int, Species> */
    private EloquentCollection $species;

    /** @var array<string, list<string>> */
    private array $baseMoveIdsBySpecies;

    private SpecialItem $boostStone;

    public function run(): void
    {
        $this->species              = Species::all();
        $this->baseMoveIdsBySpecies = $this->loadBaseMoveIdsBySpecies();
        $this->boostStone           = SpecialItem::query()->where('slug', 'boost-stone')->firstOrFail();

        $traders = $this->createTraders();
        $player  = User::query()->where('email', 'test@example.com')->first();

        $listings = $this->createListings($player instanceof User ? $traders->concat([$player]) : $traders);

        $this->makeOffers($listings, $traders, $player);
        $this->finishSomeTrades($listings);
        $this->expireOldListings($traders);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    /**
     * @return Collection<int, User>
     */
    private function createTraders(): Collection
    {
        $takenNames = User::query()->pluck('name')->map(fn (string $name) => mb_strtolower($name))->all();

        return collect(self::TRADER_NAMES)
            ->reject(fn (string $name) => in_array(mb_strtolower($name), $takenNames, true))
            ->map(function (string $name): User {
                $trader = User::factory()->create([
                    'name'       => $name,
                    'email'      => mb_strtolower($name) . '@trader.test',
                    'money'      => 50_000,
                    'created_at' => now()->subDays(fake()->numberBetween(10, 300)),
                ]);

                $this->givePokemon($trader);
                $this->giveItems($trader);

                return $trader;
            })
            ->values();
    }

    private function givePokemon(User $trader): void
    {
        foreach (range(1, 2) as $position) {
            $this->createPokemon($trader, ['in_party' => true, 'party_position' => $position, 'is_shiny' => false]);
        }

        foreach (range(1, self::BOX_POKEMON_PER_TRADER) as $ignored) {
            $this->createPokemon($trader, ['in_party' => false, 'is_shiny' => fake()->boolean(15)]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPokemon(User $trader, array $attributes): void
    {
        $species = $this->species->random();

        $pokemon = Pokemon::factory()
            ->for($trader)
            ->for($trader, 'originalUser')
            ->for($species)
            ->recycle(Pokeball::all())
            ->create([
                'level'  => fake()->numberBetween(5, 100),
                'boost'  => fake()->randomElement([0, 0, 5, 10, 20, 30, 45, 60]),
                'gender' => $species->getRandomGender(),
                ...$attributes,
            ]);

        $moveIds = $this->baseMoveIdsBySpecies[$species->id] ?? [];

        $pokemon->knownMoves()->attach(
            collect($moveIds)->mapWithKeys(fn (string $moveId, int $index) => [$moveId => ['slot' => $index + 1]])->all(),
        );
    }

    private function giveItems(User $trader): void
    {
        $items = [
            [$this->boostStone, fake()->numberBetween(20, 300)],
            ...Pokeball::query()->inRandomOrder()->take(2)->get()->map(fn (Pokeball $pokeball) => [$pokeball, fake()->numberBetween(5, 30)])->all(),
            ...EvolutionItem::query()->inRandomOrder()->take(2)->get()->map(fn (EvolutionItem $item) => [$item, fake()->numberBetween(1, 3)])->all(),
            ...Move::query()->whereNotNull('tm_code')->inRandomOrder()->take(3)->get()->map(fn (Move $move) => [$move, fake()->numberBetween(1, 2)])->all(),
        ];

        foreach ($items as [$item, $quantity]) {
            new AddInventoryItemAction()->handle($trader, $item, $quantity);
        }
    }

    /**
     * @param  Collection<int, User>  $sellers
     * @return Collection<int, TradeListing>
     */
    private function createListings(Collection $sellers): Collection
    {
        $listings = collect();

        foreach ($sellers as $seller) {
            $candidates = $seller->pokemon()
                ->tradeable()
                ->where('in_party', false)
                ->inRandomOrder()
                ->take(self::LISTINGS_PER_TRADER)
                ->get();

            foreach ($candidates as $pokemon) {
                $this->travelTo(now()->subMinutes(fake()->numberBetween(60, 6 * 24 * 60)));

                $listing = $this->attempt(fn () => new CreateListingAction()->handle($seller, $pokemon, fake()->randomElement(self::LOOKING_FOR)));

                if ($listing instanceof TradeListing) {
                    $listings->push($listing);
                }

                $this->travelBack();
            }
        }

        return $listings;
    }

    /**
     * @param  Collection<int, TradeListing>  $listings
     * @param  Collection<int, User>  $traders
     */
    private function makeOffers(Collection $listings, Collection $traders, ?User $player): void
    {
        foreach ($listings as $listing) {
            $offerers = $traders
                ->reject(fn (User $trader) => $trader->id === $listing->user_id)
                ->shuffle()
                ->take(fake()->numberBetween(0, 4));

            if ($player instanceof User && $listing->user_id !== $player->id && fake()->boolean(25)) {
                $offerers->push($player);
            }

            foreach ($offerers as $offerer) {
                $this->travelTo($this->randomMomentAfter($listing->created_at ?? now()));

                $this->attempt(fn () => new MakeOfferAction()->handle($offerer, $listing, $this->pickOfferedPokemonIds($offerer), $this->pickOfferedItems($offerer)));

                $this->travelBack();
            }
        }
    }

    /**
     * @return list<string>
     */
    private function pickOfferedPokemonIds(User $offerer): array
    {
        if (fake()->boolean(20)) {
            return [];
        }

        return array_values($offerer->pokemon()
            ->tradeable()
            ->where('in_party', false)
            ->inRandomOrder()
            ->take(fake()->numberBetween(1, 2))
            ->pluck('id')
            ->all());
    }

    /**
     * @return list<OfferedItem>
     */
    private function pickOfferedItems(User $offerer): array
    {
        if (fake()->boolean(40)) {
            return [];
        }

        return array_values($offerer->inventoryItems()
            ->owned()
            ->with('item')
            ->inRandomOrder()
            ->take(fake()->numberBetween(1, 2))
            ->get()
            ->map(fn (InventoryItem $inventoryItem) => new OfferedItem($inventoryItem->item, fake()->numberBetween(1, min(20, $inventoryItem->quantity))))
            ->all());
    }

    /**
     * @param  Collection<int, TradeListing>  $listings
     */
    private function finishSomeTrades(Collection $listings): void
    {
        foreach ($listings->shuffle() as $index => $listing) {
            $pendingOffers = $listing->offers()->pending()->get();

            $this->travelTo($this->randomMomentAfter($pendingOffers->max('created_at') ?? $listing->created_at ?? now()));

            match (true) {
                $index < 6 && $pendingOffers->isNotEmpty() => $this->attempt(fn () => new AcceptOfferAction()->handle($pendingOffers->random())),
                $index < 8                                 => $this->attempt(fn () => new CancelListingAction()->handle($listing)),
                $index < 12 && $pendingOffers->count() > 1 => $this->declineOrWithdraw($pendingOffers->first()),
                default                                    => null,
            };

            $this->travelBack();
        }
    }

    private function declineOrWithdraw(?TradeOffer $offer): void
    {
        if (! $offer instanceof TradeOffer || $offer->status !== OfferStatus::PENDING) {
            return;
        }

        $this->attempt(fn () => fake()->boolean()
            ? new DeclineOfferAction()->handle($offer)
            : new WithdrawOfferAction()->handle($offer));
    }

    /**
     * @param  Collection<int, User>  $traders
     */
    private function expireOldListings(Collection $traders): void
    {
        foreach ($traders->shuffle()->take(3) as $seller) {
            $pokemon = $seller->pokemon()->tradeable()->where('in_party', false)->inRandomOrder()->first();

            if (! $pokemon instanceof Pokemon) {
                continue;
            }

            $this->travelTo(now()->subDays(fake()->numberBetween(8, 20)));
            $listing = $this->attempt(fn () => new CreateListingAction()->handle($seller, $pokemon, fake()->randomElement(self::LOOKING_FOR)));
            $this->travelBack();

            if ($listing instanceof TradeListing) {
                $this->travelTo($listing->expires_at->addMinutes(fake()->numberBetween(1, 60)));
                $this->attempt(fn () => new ExpireListingAction()->handle($listing));
                $this->travelBack();
            }
        }
    }

    private function randomMomentAfter(CarbonImmutable|Carbon $moment): CarbonImmutable
    {
        $start = CarbonImmutable::instance($moment);
        $span  = max(1, (int) $start->diffInMinutes(now()));

        return $start->addMinutes(fake()->numberBetween(1, $span));
    }

    /**
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult|null
     */
    private function attempt(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (DomainException) {
            return null;
        }
    }

    private function travelTo(CarbonImmutable|Carbon $moment): void
    {
        Carbon::setTestNow($moment);
        CarbonImmutable::setTestNow($moment);
    }

    private function travelBack(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    /**
     * @return array<string, list<string>>
     */
    private function loadBaseMoveIdsBySpecies(): array
    {
        return DB::table('species_base_move')
            ->get(['species_id', 'move_id'])
            ->groupBy('species_id')
            ->map(fn (Collection $rows) => array_values($rows->pluck('move_id')->take((int) config('game.pokemon.max_active_moves'))->all()))
            ->all();
    }
}

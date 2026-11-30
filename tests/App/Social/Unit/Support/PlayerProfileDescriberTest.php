<?php

declare(strict_types=1);

use App\Social\Support\PlayerProfileDescriber;
use App\Trading\Actions\AcceptOfferAction;
use App\Trading\Actions\CreateListingAction;
use App\Trading\Actions\MakeOfferAction;
use App\Trading\ValueObjects\OfferedItem;
use Illuminate\Support\Facades\Notification;
use Shared\Enums\ListingStatus;
use Shared\Enums\Region;
use Shared\Models\InventoryItem;
use Shared\Models\Pokemon;
use Shared\Models\SpecialItem;
use Shared\Models\Species;
use Shared\Models\TradeListing;
use Shared\Models\Trainer;
use Shared\Models\TrainerVictory;
use Shared\Models\User;

use function Pest\Laravel\travelTo;

beforeEach(function () {
    Notification::fake();
});

it('counts the owned species, every species row and the owned shinies', function () {
    travelTo('2026-11-03 10:00:00');
    $player  = User::factory()->create(['name' => 'Ash', 'best_tower_floor' => 137]);
    $species = Species::factory()->count(5)->create();
    Pokemon::factory()->for($player)->for($species[0])->shiny()->count(2)->create();
    Pokemon::factory()->for($player)->for($species[1])->regular()->create();
    Pokemon::factory()->for(User::factory())->for($species[2])->shiny()->create();

    $profile = new PlayerProfileDescriber()->describe($player);

    expect($profile['name'])->toBe('Ash')
        ->and($profile['joinedAt']?->toDateString())->toBe('2026-11-03')
        ->and($profile['pokedexCount'])->toBe(2)
        ->and($profile['speciesCount'])->toBe(5)
        ->and($profile['shinyCount'])->toBe(2)
        ->and($profile['bestTowerFloor'])->toBe(137);
});

it('stops counting a pokemon traded away', function () {
    $seller = User::factory()->create(['money' => 500]);
    Pokemon::factory()->for($seller)->regular()->inParty()->create(['party_position' => 1]);
    $shiny = Pokemon::factory()->for($seller)->shiny()->inBox()->create();
    $buyer = User::factory()->create();
    $stone = SpecialItem::factory()->boostStone()->create();
    InventoryItem::factory()->for($buyer)->specialItem($stone)->create(['quantity' => 5]);

    $before  = new PlayerProfileDescriber()->describe($seller);
    $listing = new CreateListingAction()->handle($seller, $shiny, null);
    new AcceptOfferAction()->handle(new MakeOfferAction()->handle($buyer, $listing, [], [new OfferedItem($stone, 5)]));
    $after = new PlayerProfileDescriber()->describe($seller);

    expect($before['pokedexCount'])->toBe(2)
        ->and($before['shinyCount'])->toBe(1)
        ->and($after['pokedexCount'])->toBe(1)
        ->and($after['shinyCount'])->toBe(0);
});

it('marks the badges, the elite four and the champion per region', function () {
    $player   = User::factory()->create();
    $boulder  = Trainer::factory()->gymLeader(Region::KANTO, 1)->create(['badge_name' => 'Boulder Badge']);
    $cascade  = Trainer::factory()->gymLeader(Region::KANTO, 2)->create(['badge_name' => 'Cascade Badge']);
    $lorelei  = Trainer::factory()->eliteFourMember(Region::KANTO, 1)->create();
    $bruno    = Trainer::factory()->eliteFourMember(Region::KANTO, 2)->create();
    $champion = Trainer::factory()->champion(Region::KANTO)->create();
    Trainer::factory()->gymLeader(Region::JOHTO, 1)->create(['badge_name' => 'Zephyr Badge']);

    foreach ([$boulder, $lorelei, $bruno, $champion] as $trainer) {
        TrainerVictory::factory()->for($player)->for($trainer)->create();
    }

    TrainerVictory::factory()->for(User::factory())->for($cascade)->create();

    $regions = collect(new PlayerProfileDescriber()->describe($player)['regions'])->keyBy(fn (array $region) => $region['region']->value);

    expect($regions)->toHaveCount(count(Region::cases()))
        ->and($regions['kanto']['badges'])->toBe([
            ['name' => 'Boulder Badge', 'isEarned' => true],
            ['name' => 'Cascade Badge', 'isEarned' => false],
        ])
        ->and($regions['kanto']['hasBeatenEliteFour'])->toBeTrue()
        ->and($regions['kanto']['isChampion'])->toBeTrue()
        ->and($regions['johto']['badges'])->toBe([['name' => 'Zephyr Badge', 'isEarned' => false]])
        ->and($regions['johto']['hasBeatenEliteFour'])->toBeFalse()
        ->and($regions['johto']['isChampion'])->toBeFalse()
        ->and($regions['paldea']['badges'])->toBe([]);
});

it('needs every elite four member beaten', function () {
    $player  = User::factory()->create();
    $lorelei = Trainer::factory()->eliteFourMember(Region::KANTO, 1)->create();
    Trainer::factory()->eliteFourMember(Region::KANTO, 2)->create();
    TrainerVictory::factory()->for($player)->for($lorelei)->create();

    $kanto = new PlayerProfileDescriber()->describe($player)['regions'][0];

    expect($kanto['hasBeatenEliteFour'])->toBeFalse();
});

it('lists only the open listings of the player', function () {
    $player = User::factory()->create(['money' => 1000]);
    Pokemon::factory()->for($player)->inParty()->create(['party_position' => 1]);
    $open = new CreateListingAction()->handle($player, Pokemon::factory()->for($player)->inBox()->create(), null);
    TradeListing::factory()->for($player)->withStatus(ListingStatus::CANCELLED)->create();
    TradeListing::factory()->create();

    $listings = new PlayerProfileDescriber()->describe($player)['listings'];

    expect($listings)->toHaveCount(1)
        ->and($listings[0]['id'])->toBe($open->id)
        ->and($listings[0]['pokemon']['id'])->toBe($open->pokemon_id)
        ->and($listings[0]['sellerName'])->toBe($player->name);
});

<?php

declare(strict_types=1);

use App\Pokemon\Events\PokemonCaught;
use App\Social\Listeners\RecordCaptureOnPokemonCaught;
use Shared\Enums\CatchSource;
use Shared\Models\CaptureFeedEntry;
use Shared\Models\Pokemon;
use Shared\Models\Species;

function caughtEvent(Pokemon $pokemon, CatchSource $source = CatchSource::WILD): PokemonCaught
{
    return new PokemonCaught(
        pokemonId: $pokemon->id,
        userId: $pokemon->user_id,
        source: $source,
        speciesId: $pokemon->species_id,
        types: [],
        area: null,
        level: $pokemon->level,
        isShiny: $pokemon->is_shiny,
        isLegendary: $pokemon->species->is_legendary,
    );
}

it('records a notable catch or hatch with its level as caught', function (CatchSource $source) {
    $species = Species::factory()->create(['is_legendary' => false, 'is_mythical' => false]);
    $pokemon = Pokemon::factory()->for($species)->shiny()->create(['level' => 12]);

    new RecordCaptureOnPokemonCaught()->handle(caughtEvent($pokemon, $source));
    $pokemon->update(['level' => 40]);

    $entry = CaptureFeedEntry::query()->sole();

    expect($entry->user_id)->toBe($pokemon->user_id)
        ->and($entry->pokemon_id)->toBe($pokemon->id)
        ->and($entry->species_id)->toBe($species->id)
        ->and($entry->level)->toBe(12)
        ->and($entry->is_shiny)->toBeTrue()
        ->and($entry->source)->toBe($source);
})->with([CatchSource::WILD, CatchSource::EGG]);

it('records legendary, mythical and level 60 catches', function (array $speciesFlags, int $level) {
    $species = Species::factory()->create(['is_legendary' => false, 'is_mythical' => false, ...$speciesFlags]);
    $pokemon = Pokemon::factory()->for($species)->regular()->create(['level' => $level]);

    new RecordCaptureOnPokemonCaught()->handle(caughtEvent($pokemon));

    expect(CaptureFeedEntry::query()->count())->toBe(1);
})->with([
    'legendary' => [['is_legendary' => true], 5],
    'mythical'  => [['is_mythical' => true], 5],
    'level 60'  => [[], 60],
]);

it('skips an ordinary catch', function () {
    $species = Species::factory()->create(['is_legendary' => false, 'is_mythical' => false]);
    $pokemon = Pokemon::factory()->for($species)->regular()->create(['level' => 59]);

    new RecordCaptureOnPokemonCaught()->handle(caughtEvent($pokemon));

    expect(CaptureFeedEntry::query()->count())->toBe(0);
});

it('keeps the entry when the pokemon is released', function () {
    $pokemon = Pokemon::factory()->shiny()->create();

    new RecordCaptureOnPokemonCaught()->handle(caughtEvent($pokemon));
    $pokemon->delete();

    expect(CaptureFeedEntry::query()->sole()->pokemon_id)->toBeNull();
});

it('listens to every catch', function () {
    $pokemon = Pokemon::factory()->shiny()->create();

    PokemonCaught::dispatch(...(array) caughtEvent($pokemon));

    expect(CaptureFeedEntry::query()->count())->toBe(1);
});

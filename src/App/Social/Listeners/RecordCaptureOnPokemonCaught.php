<?php

declare(strict_types=1);

namespace App\Social\Listeners;

use App\Pokemon\Events\PokemonCaught;
use App\Social\Mechanics\NotableCaptureChecker;
use Shared\Models\CaptureFeedEntry;
use Shared\Models\Species;

final class RecordCaptureOnPokemonCaught
{
    public function handle(PokemonCaught $event): void
    {
        $species = Species::query()->findOrFail($event->speciesId);

        if (! new NotableCaptureChecker()->isNotable($species, $event->level, $event->isShiny)) {
            return;
        }

        CaptureFeedEntry::query()->create([
            'user_id'    => $event->userId,
            'pokemon_id' => $event->pokemonId,
            'species_id' => $species->id,
            'level'      => $event->level,
            'is_shiny'   => $event->isShiny,
            'source'     => $event->source,
        ]);
    }
}

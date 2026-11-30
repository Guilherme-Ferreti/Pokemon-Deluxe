<?php

declare(strict_types=1);

namespace App\Social\Support;

use Carbon\CarbonInterface;
use Shared\Enums\CatchSource;
use Shared\Models\CaptureFeedEntry;

/**
 * @phpstan-type CaptureFeedEntryProp array{id: string, playerId: string, playerName: string, verb: string, pokemonName: string, level: int, portrait: string|null, capturedAgo: string}
 */
final class CaptureFeedDescriber
{
    /**
     * @return CaptureFeedEntryProp
     */
    public function describe(CaptureFeedEntry $entry): array
    {
        return [
            'id'          => $entry->id,
            'playerId'    => $entry->user_id,
            'playerName'  => $entry->user->name,
            'verb'        => $entry->source === CatchSource::EGG ? 'hatched' : 'caught',
            'pokemonName' => $entry->species->getDisplayName($entry->is_shiny),
            'level'       => $entry->level,
            'portrait'    => $entry->species->getDisplayPortrait($entry->is_shiny),
            'capturedAgo' => $entry->created_at?->diffForHumans(['options' => CarbonInterface::JUST_NOW | CarbonInterface::ONE_DAY_WORDS]) ?? '',
        ];
    }
}

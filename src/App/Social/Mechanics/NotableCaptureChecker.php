<?php

declare(strict_types=1);

namespace App\Social\Mechanics;

use Shared\Models\Species;

final class NotableCaptureChecker
{
    public function isNotable(Species $species, int $level, bool $isShiny): bool
    {
        return $isShiny
            || $species->is_legendary
            || $species->is_mythical
            || $level >= (int) config('game.social.notable_level');
    }
}

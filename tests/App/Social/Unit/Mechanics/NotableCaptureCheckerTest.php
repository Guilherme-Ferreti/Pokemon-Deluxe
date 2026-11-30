<?php

declare(strict_types=1);

use App\Social\Mechanics\NotableCaptureChecker;
use Shared\Models\Species;

it('says whether a capture is notable', function (array $speciesFlags, int $level, bool $isShiny, bool $isNotable) {
    $species = Species::factory()->make(['is_legendary' => false, 'is_mythical' => false, ...$speciesFlags]);

    expect(new NotableCaptureChecker()->isNotable($species, $level, $isShiny))->toBe($isNotable);
})->with([
    'shiny'     => [[], 5, true, true],
    'legendary' => [['is_legendary' => true], 5, false, true],
    'mythical'  => [['is_mythical' => true], 5, false, true],
    'level 60'  => [[], 60, false, true],
    'level 59'  => [[], 59, false, false],
    'ordinary'  => [[], 12, false, false],
]);

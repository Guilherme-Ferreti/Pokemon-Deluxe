<?php

declare(strict_types=1);

namespace Shared\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Shared\ValueObjects\EncounterTrainerTeam;

/**
 * @phpstan-import-type EncounterTrainerTeamArray from EncounterTrainerTeam
 *
 * @implements CastsAttributes<EncounterTrainerTeam|null, mixed>
 */
final class AsEncounterTrainerTeam implements CastsAttributes
{
    public function get(Model $model, string $key, $value, array $attributes): ?EncounterTrainerTeam
    {
        if ($value === null) {
            return null;
        }

        throw_if(! is_string($value), InvalidArgumentException::class, "[{$key}] must be a JSON string.");

        /** @var EncounterTrainerTeamArray $data */
        $data = json_decode($value, true, flags: JSON_THROW_ON_ERROR);

        return EncounterTrainerTeam::fromArray($data);
    }

    public function set(Model $model, string $key, $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        throw_if(! $value instanceof EncounterTrainerTeam, InvalidArgumentException::class, sprintf("[{$key}] must be an instance of [%s].", EncounterTrainerTeam::class));

        return json_encode($value->toArray(), JSON_THROW_ON_ERROR);
    }
}

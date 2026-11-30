<?php

declare(strict_types=1);

namespace Shared\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Shared\ValueObjects\TowerTeam;

/**
 * @phpstan-import-type TowerTeamArray from TowerTeam
 *
 * @implements CastsAttributes<TowerTeam, mixed>
 */
final class AsTowerTeam implements CastsAttributes
{
    public function get(Model $model, string $key, $value, array $attributes): TowerTeam
    {
        throw_if(! is_string($value), InvalidArgumentException::class, "[{$key}] must be a JSON string.");

        /** @var TowerTeamArray $data */
        $data = json_decode($value, true, flags: JSON_THROW_ON_ERROR);

        return TowerTeam::fromArray($data);
    }

    public function set(Model $model, string $key, $value, array $attributes): string
    {
        throw_if(! $value instanceof TowerTeam, InvalidArgumentException::class, sprintf("[{$key}] must be an instance of [%s].", TowerTeam::class));

        return json_encode($value->toArray(), JSON_THROW_ON_ERROR);
    }
}

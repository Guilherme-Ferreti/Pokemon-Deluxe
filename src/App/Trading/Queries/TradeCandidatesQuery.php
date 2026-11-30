<?php

declare(strict_types=1);

namespace App\Trading\Queries;

use Illuminate\Database\Eloquent\Builder;
use Shared\Models\Pokemon;
use Shared\Models\User;

final class TradeCandidatesQuery
{
    /**
     * @return Builder<Pokemon>
     */
    public function handle(User $user, ?string $search): Builder
    {
        return Pokemon::query()
            ->where('pokemon.user_id', $user->id)
            ->when($search !== null, fn (Builder $query) => $query->whereRelation('species', 'name', 'like', "%{$search}%"))
            ->with('species')
            ->orderByDesc('in_party')
            ->orderBy('party_position')
            ->orderByDesc('level')
            ->orderBy('id');
    }
}

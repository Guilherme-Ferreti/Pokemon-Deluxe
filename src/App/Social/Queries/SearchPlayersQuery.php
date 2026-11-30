<?php

declare(strict_types=1);

namespace App\Social\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Shared\Models\User;

final class SearchPlayersQuery
{
    /**
     * @return Builder<User>
     */
    public function handle(?string $search): Builder
    {
        return User::query()
            ->select(['id', 'name', 'created_at'])
            ->selectSub(fn (QueryBuilder $query) => $query
                ->from('pokemon')
                ->selectRaw('count(distinct species_id)')
                ->whereColumn('pokemon.user_id', 'users.id'), 'pokedex_count')
            ->when(
                $search !== null,
                fn (Builder $query) => $query
                    ->whereRaw("lower(name) like ? escape '\\'", ['%' . $this->escapeLikeWildcards(mb_strtolower((string) $search)) . '%'])
                    ->orderByRaw('lower(name)'),
                fn (Builder $query) => $query->latest()->orderByDesc('id'),
            );
    }

    private function escapeLikeWildcards(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}

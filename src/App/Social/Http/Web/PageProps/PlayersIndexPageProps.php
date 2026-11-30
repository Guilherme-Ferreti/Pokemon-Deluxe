<?php

declare(strict_types=1);

namespace App\Social\Http\Web\PageProps;

use App\Social\Queries\SearchPlayersQuery;
use Illuminate\Http\Request;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Shared\Helpers\AppHelper;
use Shared\Models\Species;
use Shared\Models\User;

/**
 * @phpstan-type PlayerRowProp array{id: string, name: string, joinedOn: string|null, isJoinedToday: bool, pokedexPercentage: int}
 */
final readonly class PlayersIndexPageProps implements ProvidesInertiaProperties
{
    /**
     * @return array<string, mixed>
     */
    public function toInertiaProperties(RenderContext $context): array
    {
        $search = $this->search($context->request);

        return [
            'players' => fn () => $this->getPlayersProp($search),
            'search'  => $search,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getPlayersProp(?string $search): array
    {
        $speciesCount = Species::query()->count();

        $players = new SearchPlayersQuery()
            ->handle($search)
            ->paginate((int) config('game.social.players_page_size'))
            ->withQueryString();

        return AppHelper::paginatorToArray($players, fn (User $player) => $this->describePlayer($player, $speciesCount));
    }

    /**
     * @return PlayerRowProp
     */
    private function describePlayer(User $player, int $speciesCount): array
    {
        $pokedexCount = (int) $player->getAttribute('pokedex_count');

        return [
            'id'                => $player->id,
            'name'              => $player->name,
            'joinedOn'          => $player->created_at?->format('M Y'),
            'isJoinedToday'     => $player->created_at?->isToday() ?? false,
            'pokedexPercentage' => $speciesCount === 0 ? 0 : (int) round($pokedexCount / $speciesCount * 100),
        ];
    }

    private function search(Request $request): ?string
    {
        $search = $request->string('search')->trim()->value();

        return $search === '' ? null : $search;
    }
}

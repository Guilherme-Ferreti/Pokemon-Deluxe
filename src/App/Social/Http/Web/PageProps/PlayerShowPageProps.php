<?php

declare(strict_types=1);

namespace App\Social\Http\Web\PageProps;

use App\Social\Support\PlayerProfileDescriber;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Shared\Models\User;

final readonly class PlayerShowPageProps implements ProvidesInertiaProperties
{
    public function __construct(
        private User $player,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toInertiaProperties(RenderContext $context): array
    {
        $profile = new PlayerProfileDescriber()->describe($this->player);

        return [
            'player' => [
                ...$profile,
                'joinedOn'      => $profile['joinedAt']?->format('M Y'),
                'isJoinedToday' => $profile['joinedAt']?->isToday() ?? false,
                'isOwnProfile'  => $this->player->id === currentUser()->id,
            ],
        ];
    }
}

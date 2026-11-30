<?php

declare(strict_types=1);

namespace App\Inventory\Actions;

use App\Inventory\Exceptions\InsufficientInventoryException;
use Shared\Models\InventoryItem;
use Shared\Models\SpecialItem;
use Shared\Models\User;

final class SetXpShareAction
{
    private User $user;

    private SpecialItem $xpShare;

    public function handle(User $user, bool $isEnabled): void
    {
        $this->user = $user;

        $this->loadXpShare();

        $this->ensureXpShareIsOwned();

        $this->user->is_xp_share_enabled = $isEnabled;
        $this->user->save();
    }

    private function loadXpShare(): void
    {
        $this->xpShare = SpecialItem::query()->where('slug', 'xp-share')->firstOrFail();
    }

    private function ensureXpShareIsOwned(): void
    {
        $isOwned = InventoryItem::query()->whereBelongsTo($this->user)->forItem($this->xpShare)->owned()->exists();

        throw_unless($isOwned, fn () => new InsufficientInventoryException($this->xpShare));
    }
}

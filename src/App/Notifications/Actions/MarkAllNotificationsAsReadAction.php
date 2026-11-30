<?php

declare(strict_types=1);

namespace App\Notifications\Actions;

use Shared\Models\User;

final class MarkAllNotificationsAsReadAction
{
    public function handle(User $user): void
    {
        $user->unreadNotifications()->update(['read_at' => now()]);
    }
}

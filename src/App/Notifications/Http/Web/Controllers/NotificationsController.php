<?php

declare(strict_types=1);

namespace App\Notifications\Http\Web\Controllers;

use Carbon\CarbonInterface;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Shared\Base\Controller;

final class NotificationsController extends Controller
{
    /**
     * @return list<array{id: string, message: string, url: string|null, isRead: bool, timeAgo: string}>
     */
    public function index(): array
    {
        return array_values(currentUser()
            ->notifications()
            ->limit((int) config('game.notifications.list_size'))
            ->get()
            ->map(fn (DatabaseNotification $notification) => [
                'id'      => $notification->id,
                'message' => Arr::string($notification->data, 'message'),
                'url'     => Route::has(Arr::string($notification->data, 'routeName'))
                    ? route(Arr::string($notification->data, 'routeName'), Arr::array($notification->data, 'routeParameters'))
                    : null,
                'isRead'  => $notification->read_at !== null,
                'timeAgo' => $notification->created_at?->diffForHumans(['options' => CarbonInterface::JUST_NOW | CarbonInterface::ONE_DAY_WORDS]) ?? '',
            ])
            ->all());
    }
}

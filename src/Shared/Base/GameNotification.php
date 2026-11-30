<?php

declare(strict_types=1);

namespace Shared\Base;

use Illuminate\Notifications\Notification;

abstract class GameNotification extends Notification
{
    abstract public function message(): string;

    abstract public function routeName(): string;

    /**
     * @return array<string, mixed>
     */
    public function routeParameters(): array
    {
        return [];
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{message: string, routeName: string, routeParameters: array<string, mixed>}
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'message'         => $this->message(),
            'routeName'       => $this->routeName(),
            'routeParameters' => $this->routeParameters(),
        ];
    }
}

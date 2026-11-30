<?php

declare(strict_types=1);

namespace App\Notifications\Http\Web\Controllers;

use App\Notifications\Actions\MarkAllNotificationsAsReadAction;
use Illuminate\Http\RedirectResponse;
use Shared\Base\Controller;

final class MarkNotificationsAsReadController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        new MarkAllNotificationsAsReadAction()->handle(currentUser());

        return back();
    }
}

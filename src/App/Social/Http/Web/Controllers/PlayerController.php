<?php

declare(strict_types=1);

namespace App\Social\Http\Web\Controllers;

use App\Social\Http\Web\PageProps\PlayerShowPageProps;
use App\Social\Http\Web\PageProps\PlayersIndexPageProps;
use Inertia\Response;
use Shared\Base\Controller;
use Shared\Models\User;

final class PlayerController extends Controller
{
    public function index(): Response
    {
        return inertia('Social::Players/Index')->with(new PlayersIndexPageProps);
    }

    public function show(User $user): Response
    {
        return inertia('Social::Players/Show')->with(new PlayerShowPageProps($user));
    }
}

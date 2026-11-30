<?php

declare(strict_types=1);

namespace App\Trading\Http\Web\Controllers;

use App\Trading\Http\Web\PageProps\TradeMarketIndexPageProps;
use Inertia\Response;
use Shared\Base\Controller;

final class TradeMarketController extends Controller
{
    public function index(): Response
    {
        return inertia('Trading::Market/Index')->with(new TradeMarketIndexPageProps);
    }
}

<?php

declare(strict_types=1);

namespace App\Trading\Http\Web\Controllers;

use App\Trading\Http\Web\PageProps\MyTradesIndexPageProps;
use Inertia\Response;
use Shared\Base\Controller;

final class MyTradesController extends Controller
{
    public function index(): Response
    {
        return inertia('Trading::Mine/Index')->with(new MyTradesIndexPageProps);
    }
}

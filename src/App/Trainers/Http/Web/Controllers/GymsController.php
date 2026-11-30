<?php

declare(strict_types=1);

namespace App\Trainers\Http\Web\Controllers;

use App\Trainers\Http\Web\PageProps\GymsIndexPageProps;
use Illuminate\Http\Request;
use Inertia\Response;
use Shared\Base\Controller;
use Shared\Enums\Region;

final class GymsController extends Controller
{
    public function index(Request $request): Response
    {
        $region = $request->enum('region', Region::class) ?? Region::KANTO;

        return inertia('Trainers::Gyms/Index')->with(new GymsIndexPageProps($region));
    }
}

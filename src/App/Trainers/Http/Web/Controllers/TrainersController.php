<?php

declare(strict_types=1);

namespace App\Trainers\Http\Web\Controllers;

use App\Trainers\Http\Web\PageProps\TrainersIndexPageProps;
use Inertia\Response;
use Shared\Base\Controller;

final class TrainersController extends Controller
{
    public function index(): Response
    {
        return inertia('Trainers::Trainers/Index')->with(new TrainersIndexPageProps);
    }
}

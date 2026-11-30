<?php

namespace App\Http\Controllers;

use App\Actions\Charts\ShowChartsAction;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class ChartsController extends Controller
{
    public function index(ShowChartsAction $action): Response
    {
        return Inertia::render('charts/Index', $action->handle(CarbonImmutable::today()));
    }
}

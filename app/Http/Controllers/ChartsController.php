<?php

namespace App\Http\Controllers;

use App\Actions\Charts\ShowChartsAction;
use App\Data\Charts\ChartsFilterData;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class ChartsController extends Controller
{
    public function index(ChartsFilterData $filter, ShowChartsAction $action): Response
    {
        return Inertia::render('charts/Index', $action->handle($filter, CarbonImmutable::today()));
    }
}

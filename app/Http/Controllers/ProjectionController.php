<?php

namespace App\Http\Controllers;

use App\Actions\Projection\ShowProjectionAction;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class ProjectionController extends Controller
{
    public function index(ShowProjectionAction $action): Response
    {
        return Inertia::render('projection/Index', $action->handle(CarbonImmutable::today()));
    }
}

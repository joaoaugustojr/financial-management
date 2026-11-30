<?php

namespace App\Http\Controllers;

use App\Actions\People\ListPeopleAction;
use App\Actions\Receivables\ShowReceivablesAction;
use App\Data\People\PersonData;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class ReceivablesController extends Controller
{
    public function index(ShowReceivablesAction $action, ListPeopleAction $people): Response
    {
        return Inertia::render('receivables/Index', [
            ...$action->handle(CarbonImmutable::today()),
            'people' => $people->handle(false)->map(PersonData::fromModel(...))->values(),
        ]);
    }
}

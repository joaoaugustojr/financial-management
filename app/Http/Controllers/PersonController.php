<?php

namespace App\Http\Controllers;

use App\Actions\People\ListPeopleAction;
use App\Actions\People\SavePersonAction;
use App\Actions\People\SetPersonArchivedAction;
use App\Data\People\PersonData;
use App\Data\People\SavePersonData;
use App\Models\Person;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PersonController extends Controller
{
    public function index(Request $request, ListPeopleAction $action): Response
    {
        $withArchived = $request->boolean('archived');

        return Inertia::render('people/Index', [
            'people' => $action->handle($withArchived)->map(PersonData::fromModel(...))->values(),
            'showArchived' => $withArchived,
        ]);
    }

    public function store(SavePersonData $data, SavePersonAction $action): RedirectResponse
    {
        $action->handle($data);

        return back();
    }

    public function update(Person $person, SavePersonData $data, SavePersonAction $action): RedirectResponse
    {
        $action->handle($data, $person);

        return back();
    }

    public function archive(Person $person, SetPersonArchivedAction $action): RedirectResponse
    {
        $action->handle($person, true);

        return back();
    }

    public function restore(Person $person, SetPersonArchivedAction $action): RedirectResponse
    {
        $action->handle($person, false);

        return back();
    }
}

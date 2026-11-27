<?php

namespace App\Http\Controllers;

use App\Actions\People\ListPeopleAction;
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

    public function store(SavePersonData $data): RedirectResponse
    {
        Person::create($data->toArray());

        return back();
    }

    public function update(Person $person, SavePersonData $data): RedirectResponse
    {
        $person->update($data->toArray());

        return back();
    }

    public function archived(Request $request, Person $person): RedirectResponse
    {
        $person->setArchived($request->boolean('archived'));

        return back();
    }
}

<?php

namespace App\Actions\People;

use App\Data\People\SavePersonData;
use App\Models\Person;

class SavePersonAction
{
    public function handle(SavePersonData $data, ?Person $person = null): Person
    {
        $person ??= new Person;
        $person->fill(['name' => $data->name])->save();

        return $person;
    }
}

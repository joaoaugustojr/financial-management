<?php

namespace App\Actions\People;

use App\Models\Person;

class SetPersonArchivedAction
{
    public function handle(Person $person, bool $archived): Person
    {
        $person->update(['archived_at' => $archived ? now() : null]);

        return $person;
    }
}

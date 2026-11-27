<?php

namespace App\Actions\People;

use App\Models\Person;
use Illuminate\Database\Eloquent\Collection;

class ListPeopleAction
{
    /**
     * @return Collection<int, Person>
     */
    public function handle(bool $withArchived = false): Collection
    {
        return Person::query()
            ->when(! $withArchived, fn ($query) => $query->whereNull('archived_at'))
            ->orderBy('name')
            ->get();
    }
}

<?php

namespace App\Actions\DescriptionLinks;

use App\Models\DescriptionLink;
use Illuminate\Database\Eloquent\Collection;

class ListDescriptionLinksAction
{
    /**
     * @return Collection<int, DescriptionLink>
     */
    public function handle(): Collection
    {
        return DescriptionLink::query()->orderBy('description')->get();
    }
}

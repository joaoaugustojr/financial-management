<?php

namespace App\Http\Controllers;

use App\Actions\DescriptionLinks\ListDescriptionLinksAction;
use App\Actions\Registry\ListFormOptionsAction;
use App\Data\DescriptionLinks\DescriptionLinkData;
use App\Data\DescriptionLinks\SaveDescriptionLinkData;
use App\Models\DescriptionLink;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DescriptionLinkController extends Controller
{
    public function index(ListDescriptionLinksAction $action, ListFormOptionsAction $options): Response
    {
        return Inertia::render('description-links/Index', [
            'links' => $action->handle()->map(DescriptionLinkData::fromModel(...))->values(),
            ...$options->handle(),
        ]);
    }

    public function update(DescriptionLink $descriptionLink, SaveDescriptionLinkData $data): RedirectResponse
    {
        $descriptionLink->update($data->toArray());

        return back();
    }

    public function destroy(DescriptionLink $descriptionLink): RedirectResponse
    {
        $descriptionLink->delete();

        return back();
    }
}

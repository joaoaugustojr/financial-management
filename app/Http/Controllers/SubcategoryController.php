<?php

namespace App\Http\Controllers;

use App\Actions\Categories\ReorderAction;
use App\Data\Categories\ReorderData;
use App\Data\Categories\SaveSubcategoryData;
use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SubcategoryController extends Controller
{
    public function store(Category $category, SaveSubcategoryData $data): RedirectResponse
    {
        $category->subcategories()->create($data->toArray());

        return back();
    }

    public function update(Subcategory $subcategory, SaveSubcategoryData $data): RedirectResponse
    {
        $subcategory->update($data->toArray());

        return back();
    }

    public function archived(Request $request, Subcategory $subcategory): RedirectResponse
    {
        $subcategory->setArchived($request->boolean('archived'));

        return back();
    }

    public function reorder(Category $category, ReorderData $data, ReorderAction $action): RedirectResponse
    {
        $action->handle($category->subcategories()->getQuery(), $data->ids);

        return back();
    }
}

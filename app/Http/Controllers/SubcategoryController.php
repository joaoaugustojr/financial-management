<?php

namespace App\Http\Controllers;

use App\Actions\Categories\CreateSubcategoryAction;
use App\Actions\Categories\ReorderAction;
use App\Actions\Categories\SetSubcategoryArchivedAction;
use App\Actions\Categories\UpdateSubcategoryAction;
use App\Data\Categories\ReorderData;
use App\Data\Categories\SaveSubcategoryData;
use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Http\RedirectResponse;

class SubcategoryController extends Controller
{
    public function store(Category $category, SaveSubcategoryData $data, CreateSubcategoryAction $action): RedirectResponse
    {
        $action->handle($category, $data);

        return back();
    }

    public function update(Subcategory $subcategory, SaveSubcategoryData $data, UpdateSubcategoryAction $action): RedirectResponse
    {
        $action->handle($subcategory, $data);

        return back();
    }

    public function archive(Subcategory $subcategory, SetSubcategoryArchivedAction $action): RedirectResponse
    {
        $action->handle($subcategory, true);

        return back();
    }

    public function restore(Subcategory $subcategory, SetSubcategoryArchivedAction $action): RedirectResponse
    {
        $action->handle($subcategory, false);

        return back();
    }

    public function reorder(Category $category, ReorderData $data, ReorderAction $action): RedirectResponse
    {
        $action->handle($category->subcategories()->getQuery(), $data->ids);

        return back();
    }
}

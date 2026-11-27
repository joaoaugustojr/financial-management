<?php

namespace App\Http\Controllers;

use App\Actions\Categories\ListCategoriesAction;
use App\Actions\Categories\ReorderAction;
use App\Data\Categories\CategoryData;
use App\Data\Categories\ReorderData;
use App\Data\Categories\SaveCategoryData;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Request $request, ListCategoriesAction $action): Response
    {
        $withArchived = $request->boolean('archived');

        return Inertia::render('categories/Index', [
            'categories' => $action->handle($withArchived)->map(CategoryData::fromModel(...))->values(),
            'showArchived' => $withArchived,
        ]);
    }

    public function store(SaveCategoryData $data): RedirectResponse
    {
        Category::create($data->toArray());

        return back();
    }

    public function update(Category $category, SaveCategoryData $data): RedirectResponse
    {
        $category->update($data->toArray());

        return back();
    }

    public function archived(Request $request, Category $category): RedirectResponse
    {
        $category->setArchived($request->boolean('archived'));

        return back();
    }

    public function reorder(ReorderData $data, ReorderAction $action): RedirectResponse
    {
        $action->handle(Category::query(), $data->ids);

        return back();
    }
}

<?php

namespace App\Http\Controllers;

use App\Actions\Categories\CreateCategoryAction;
use App\Actions\Categories\ListCategoriesAction;
use App\Actions\Categories\ReorderAction;
use App\Actions\Categories\SetCategoryArchivedAction;
use App\Actions\Categories\UpdateCategoryAction;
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

    public function store(SaveCategoryData $data, CreateCategoryAction $action): RedirectResponse
    {
        $action->handle($data);

        return back();
    }

    public function update(Category $category, SaveCategoryData $data, UpdateCategoryAction $action): RedirectResponse
    {
        $action->handle($category, $data);

        return back();
    }

    public function archive(Category $category, SetCategoryArchivedAction $action): RedirectResponse
    {
        $action->handle($category, true);

        return back();
    }

    public function restore(Category $category, SetCategoryArchivedAction $action): RedirectResponse
    {
        $action->handle($category, false);

        return back();
    }

    public function reorder(ReorderData $data, ReorderAction $action): RedirectResponse
    {
        $action->handle(Category::query(), $data->ids);

        return back();
    }
}

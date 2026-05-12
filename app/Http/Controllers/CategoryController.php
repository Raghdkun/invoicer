<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;

class CategoryController extends Controller
{
    public function store(StoreCategoryRequest $request, Project $project): RedirectResponse
    {
        $position = (int) ($project->categories()->max('position') ?? -1) + 1;

        Category::create([
            ...$request->validated(),
            'project_id' => $project->id,
            'position' => $position,
        ]);

        return back()->with('success', 'Category added.');
    }

    public function update(UpdateCategoryRequest $request, Project $project, Category $category): RedirectResponse
    {
        abort_if($category->project_id !== $project->id, 404);

        $category->update($request->validated());

        return back()->with('success', 'Category updated.');
    }

    public function destroy(Project $project, Category $category): RedirectResponse
    {
        abort_if($category->project_id !== $project->id, 404);
        $this->authorize('delete', $category);

        $category->delete();

        return back()->with('success', 'Category deleted.');
    }
}

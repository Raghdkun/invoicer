<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFeatureRequest;
use App\Http\Requests\UpdateFeatureRequest;
use App\Models\Category;
use App\Models\Feature;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;

class FeatureController extends Controller
{
    public function store(StoreFeatureRequest $request, Project $project, Category $category): RedirectResponse
    {
        abort_if($category->project_id !== $project->id, 404);

        $position = (int) ($category->features()->max('position') ?? -1) + 1;

        Feature::create([
            ...$request->validated(),
            'category_id' => $category->id,
            'position' => $position,
        ]);

        return back()->with('success', 'Feature added.');
    }

    public function update(
        UpdateFeatureRequest $request,
        Project $project,
        Category $category,
        Feature $feature,
    ): RedirectResponse {
        abort_if(
            $category->project_id !== $project->id || $feature->category_id !== $category->id,
            404,
        );

        $feature->update($request->validated());

        return back()->with('success', 'Feature updated.');
    }

    public function destroy(Project $project, Category $category, Feature $feature): RedirectResponse
    {
        abort_if(
            $category->project_id !== $project->id || $feature->category_id !== $category->id,
            404,
        );
        $this->authorize('delete', $feature);

        $feature->delete();

        return back()->with('success', 'Feature deleted.');
    }
}

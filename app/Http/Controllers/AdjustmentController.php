<?php

namespace App\Http\Controllers;

use App\Enums\AdjustmentStatus;
use App\Http\Requests\StoreAdjustmentRequest;
use App\Http\Requests\UpdateAdjustmentRequest;
use App\Models\Adjustment;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;

class AdjustmentController extends Controller
{
    public function store(StoreAdjustmentRequest $request, Project $project): RedirectResponse
    {
        Adjustment::create([
            ...$request->validated(),
            'project_id' => $project->id,
            'team_id' => $project->team_id,
            'currency' => $project->currency,
            'status' => AdjustmentStatus::Proposed->value,
        ]);

        return back()->with('success', 'Adjustment recorded.');
    }

    public function update(
        UpdateAdjustmentRequest $request,
        Project $project,
        Adjustment $adjustment,
    ): RedirectResponse {
        abort_if($adjustment->project_id !== $project->id, 404);

        $adjustment->update($request->validated());

        return back()->with('success', 'Adjustment updated.');
    }

    public function destroy(Project $project, Adjustment $adjustment): RedirectResponse
    {
        abort_if($adjustment->project_id !== $project->id, 404);
        $this->authorize('delete', $adjustment);

        $adjustment->delete();

        return back()->with('success', 'Adjustment removed.');
    }

    public function reject(Project $project, Adjustment $adjustment): RedirectResponse
    {
        abort_if($adjustment->project_id !== $project->id, 404);
        $this->authorize('reject', $adjustment);

        $adjustment->update(['status' => AdjustmentStatus::Rejected->value]);

        return back()->with('success', 'Adjustment rejected.');
    }
}

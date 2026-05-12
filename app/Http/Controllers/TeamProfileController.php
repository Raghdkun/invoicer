<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateTeamProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        abort_unless($request->user()->isAdmin(), 403);

        return Inertia::render('settings/team', [
            'team' => $request->user()->team,
        ]);
    }

    public function update(UpdateTeamProfileRequest $request): RedirectResponse
    {
        $request->user()->team->update($request->validated());

        return back()->with('success', 'Team profile updated.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\FeatureStatus;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Mail\ClientProjectInvitation;
use App\Models\Client;
use App\Models\PortalAccess;
use App\Models\Project;
use App\Services\PortalLinkGenerator;
use App\Services\ProjectReportPdfRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(\Illuminate\Http\Request $request): Response
    {
        $this->authorize('viewAny', Project::class);

        $search = $request->string('search')->trim()->toString();

        $projects = Project::query()
            ->with('clients:id,name')
            ->withCount('categories')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderByDesc('updated_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('projects/index', [
            'projects' => $projects,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Project::class);

        return Inertia::render('projects/create', [
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $clientIds = $data['client_ids'] ?? [];
        unset($data['client_ids']);

        $project = Project::create($data);
        $project->clients()->sync($clientIds);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Project created.');
    }

    public function show(Project $project, PortalLinkGenerator $links): Response
    {
        $this->authorize('view', $project);

        $project->load([
            'clients:id,name,email',
            'categories.features',
            'invoices',
            'adjustments.sourceFeature:id,name_en',
        ]);

        $portalAccesses = PortalAccess::query()
            ->where('team_id', $project->team_id)
            ->where('subject_type', Project::class)
            ->where('subject_id', $project->id)
            ->orderByDesc('accessed_at')
            ->limit(10)
            ->get(['id', 'action', 'ip_address', 'accessed_at']);

        return Inertia::render('projects/show', [
            'project' => $project,
            'subtotals' => $project->categories->mapWithKeys(
                fn ($category) => [$category->id => $category->subtotal()],
            ),
            'total' => $project->total(),
            'feature_statuses' => FeatureStatus::options(),
            'portal_url' => $links->projectUrl($project),
            'portal_accesses' => $portalAccesses,
        ]);
    }

    public function edit(Project $project): Response
    {
        $this->authorize('update', $project);

        $project->load('clients:id');

        return Inertia::render('projects/edit', [
            'project' => $project,
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'selected_client_ids' => $project->clients->pluck('id'),
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $data = $request->validated();
        $clientIds = $data['client_ids'] ?? [];
        unset($data['client_ids']);

        $project->update($data);
        $project->clients()->sync($clientIds);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Project updated.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->authorize('delete', $project);

        $project->delete();

        return redirect()
            ->route('projects.index')
            ->with('success', 'Project deleted.');
    }

    public function emailShareLink(Project $project, PortalLinkGenerator $links): RedirectResponse
    {
        $this->authorize('view', $project);

        $recipients = $project->clients()
            ->whereNotNull('email')
            ->pluck('email')
            ->all();

        if (empty($recipients)) {
            return back()->withErrors([
                'email' => 'No client on this project has an email address.',
            ]);
        }

        $url = $links->projectUrl($project);
        foreach ($recipients as $email) {
            Mail::to($email)->send(new ClientProjectInvitation($project, $url));
        }

        return back()->with('success', 'Project link emailed to '.count($recipients).' recipient(s).');
    }

    public function reportPdf(Project $project, ProjectReportPdfRenderer $renderer): HttpResponse
    {
        $this->authorize('view', $project);

        $contents = $renderer->render($project);
        $filename = $renderer->filenameFor($project);
        $isPdf = ! config('services.pdf.fake');

        return response($contents, 200, [
            'Content-Type' => $isPdf ? 'application/pdf' : 'text/html; charset=UTF-8',
            'Content-Disposition' => $isPdf
                ? 'inline; filename="'.$filename.'"'
                : 'inline',
        ]);
    }
}

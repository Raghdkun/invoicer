<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContractTemplateRequest;
use App\Http\Requests\UpdateContractTemplateRequest;
use App\Models\ContractTemplate;
use App\Services\ContractRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ContractTemplateController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', ContractTemplate::class);

        return Inertia::render('contract-templates/index', [
            'templates' => ContractTemplate::query()->orderBy('name')->get(),
        ]);
    }

    public function create(ContractRenderer $renderer): Response
    {
        $this->authorize('create', ContractTemplate::class);

        return Inertia::render('contract-templates/create', [
            'default_body' => $renderer->defaultTemplateBody(),
        ]);
    }

    public function store(StoreContractTemplateRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request): void {
            if (! empty($data['is_default'])) {
                ContractTemplate::query()
                    ->where('team_id', $request->user()->team_id)
                    ->update(['is_default' => false]);
            }
            ContractTemplate::create($data);
        });

        return redirect()->route('contract-templates.index')->with('success', 'Template created.');
    }

    public function show(ContractTemplate $contractTemplate): Response
    {
        $this->authorize('view', $contractTemplate);

        return Inertia::render('contract-templates/show', [
            'template' => $contractTemplate,
        ]);
    }

    public function edit(ContractTemplate $contractTemplate): Response
    {
        $this->authorize('update', $contractTemplate);

        return Inertia::render('contract-templates/edit', [
            'template' => $contractTemplate,
        ]);
    }

    public function update(UpdateContractTemplateRequest $request, ContractTemplate $contractTemplate): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request, $contractTemplate): void {
            if (! empty($data['is_default'])) {
                ContractTemplate::query()
                    ->where('team_id', $request->user()->team_id)
                    ->whereKeyNot($contractTemplate->id)
                    ->update(['is_default' => false]);
            }
            $contractTemplate->update($data);
        });

        return redirect()->route('contract-templates.index')->with('success', 'Template updated.');
    }

    public function destroy(ContractTemplate $contractTemplate): RedirectResponse
    {
        $this->authorize('delete', $contractTemplate);

        $contractTemplate->delete();

        return redirect()->route('contract-templates.index')->with('success', 'Template deleted.');
    }
}

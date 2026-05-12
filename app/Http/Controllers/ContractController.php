<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Enums\SignerType;
use App\Http\Requests\StoreContractRequest;
use App\Http\Requests\StoreContractSignatureRequest;
use App\Http\Requests\UpdateContractRequest;
use App\Mail\ClientContractInvitation;
use App\Models\Contract;
use App\Models\ContractTemplate;
use App\Models\Project;
use App\Services\ContractPdfRenderer;
use App\Services\ContractRenderer;
use App\Services\PortalLinkGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class ContractController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Contract::class);

        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();
        $statuses = array_map(fn ($c) => $c->value, ContractStatus::cases());

        $contracts = Contract::query()
            ->with(['project:id,name'])
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('project', fn ($p) => $p->where('name', 'like', "%{$search}%"));
            }))
            ->when(in_array($status, $statuses, true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('contracts/index', [
            'contracts' => $contracts,
            'filters' => ['search' => $search, 'status' => $status],
            'statuses' => array_map(
                fn ($c) => ['value' => $c->value, 'label' => $c->label()],
                ContractStatus::cases(),
            ),
        ]);
    }

    public function create(Project $project, Request $request, ContractRenderer $renderer): Response
    {
        $this->authorize('create', [Contract::class, $project]);

        $project->loadMissing(['clients']);
        $team = $request->user()->team;
        $primaryClient = $project->clients->first();
        $nextVersion = Contract::nextVersionFor($project->id);

        $templates = ContractTemplate::query()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'name', 'body', 'is_default']);

        $selectedTemplateId = $request->integer('template');
        $selectedBody = $selectedTemplateId
            ? optional($templates->firstWhere('id', $selectedTemplateId))->body
            : null;

        return Inertia::render('contracts/create', [
            'project' => $project,
            'templates' => $templates,
            'default_body' => $renderer->defaultTemplateBody(),
            'selected_body' => $selectedBody,
            'next_version' => $nextVersion,
            'dev_team_defaults' => [
                'name' => $team->profile_legal_name ?? $team->name,
                'email' => $team->profile_email,
                'phone' => $team->profile_phone,
                'address' => $team->profile_address,
            ],
            'client_defaults' => [
                'name' => $primaryClient?->name ?? '',
                'phone' => $primaryClient?->phone ?? '',
                'address' => $primaryClient?->address ?? '',
            ],
        ]);
    }

    public function store(
        StoreContractRequest $request,
        Project $project,
        ContractRenderer $renderer,
    ): RedirectResponse {
        $data = $request->validated();
        $version = Contract::nextVersionFor($project->id);

        $overrides = [
            'project' => ['name' => $project->name, 'description' => $project->description],
            'dev_team' => [
                'name' => $data['dev_team_name'],
                'email' => $data['dev_team_email'] ?? '',
                'phone' => $data['dev_team_phone'] ?? '',
                'address' => $data['dev_team_address'] ?? '',
            ],
            'client' => [
                'name' => $data['client_name'],
                'phone' => $data['client_phone'] ?? '',
                'address' => $data['client_address'] ?? '',
            ],
        ];

        $renderedBody = $renderer->render(
            $data['body'],
            $project,
            $request->user()->team,
            $overrides,
            $version,
        );

        $contract = DB::transaction(function () use ($data, $project, $request, $renderedBody, $version): Contract {
            return Contract::create([
                'team_id' => $request->user()->team_id,
                'project_id' => $project->id,
                'contract_template_id' => $data['contract_template_id'] ?? null,
                'version' => $version,
                'title' => $data['title'],
                'body' => $renderedBody,
                'status' => ContractStatus::Draft,
                'dev_team_name' => $data['dev_team_name'],
                'dev_team_email' => $data['dev_team_email'] ?? null,
                'dev_team_phone' => $data['dev_team_phone'] ?? null,
                'dev_team_address' => $data['dev_team_address'] ?? null,
                'client_name' => $data['client_name'],
                'client_phone' => $data['client_phone'] ?? null,
                'client_address' => $data['client_address'] ?? null,
            ]);
        });

        return redirect()
            ->route('contracts.show', $contract)
            ->with('success', "Contract v{$contract->version} drafted.");
    }

    public function show(Contract $contract, PortalLinkGenerator $links): Response
    {
        $this->authorize('view', $contract);

        $contract->load(['project.clients:id,name,email', 'signatures']);

        $portalAccesses = \App\Models\PortalAccess::query()
            ->where('team_id', $contract->team_id)
            ->where('subject_type', Contract::class)
            ->where('subject_id', $contract->id)
            ->orderByDesc('accessed_at')
            ->limit(10)
            ->get(['id', 'action', 'ip_address', 'accessed_at']);

        return Inertia::render('contracts/show', [
            'contract' => $contract,
            'admin_signature' => $contract->signatureBy(SignerType::Admin),
            'client_signature' => $contract->signatureBy(SignerType::Client),
            'portal_url' => $links->contractUrl($contract),
            'portal_accesses' => $portalAccesses,
        ]);
    }

    public function edit(Contract $contract): Response
    {
        $this->authorize('update', $contract);

        $contract->load('project:id,name');

        return Inertia::render('contracts/edit', [
            'contract' => $contract,
        ]);
    }

    public function update(UpdateContractRequest $request, Contract $contract): RedirectResponse
    {
        $contract->update($request->validated());

        return redirect()
            ->route('contracts.show', $contract)
            ->with('success', 'Contract updated.');
    }

    public function destroy(Contract $contract): RedirectResponse
    {
        $this->authorize('delete', $contract);

        $contract->delete();

        return redirect()->route('contracts.index')->with('success', 'Draft contract deleted.');
    }

    public function markSent(Contract $contract): RedirectResponse
    {
        $this->authorize('transition', $contract);

        if ($contract->status === ContractStatus::Draft) {
            $contract->update(['status' => ContractStatus::Sent]);
        }

        return back()->with('success', "Contract v{$contract->version} marked as sent.");
    }

    public function voidContract(Contract $contract): RedirectResponse
    {
        $this->authorize('transition', $contract);

        $contract->update(['status' => ContractStatus::Void]);

        return back()->with('success', "Contract v{$contract->version} voided.");
    }

    public function signAsAdmin(
        StoreContractSignatureRequest $request,
        Contract $contract,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $contract): void {
            $contract->signatures()->create([
                'signer_type' => SignerType::Admin->value,
                'signer_name' => $request->validated('signer_name'),
                'signature_image' => $request->validated('signature_image'),
                'signed_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            ]);

            $contract->refresh()->load('signatures');
            $contract->recomputeStatusFromSignatures();
        });

        return back()->with('success', 'Signed.');
    }

    public function emailShareLink(Contract $contract, PortalLinkGenerator $links): RedirectResponse
    {
        $this->authorize('view', $contract);

        $recipients = $contract->project->clients()
            ->whereNotNull('email')
            ->pluck('email')
            ->all();

        if (empty($recipients)) {
            return back()->withErrors([
                'email' => 'No client on this project has an email address.',
            ]);
        }

        $url = $links->contractUrl($contract);
        foreach ($recipients as $email) {
            Mail::to($email)->send(new ClientContractInvitation($contract, $url));
        }

        return back()->with('success', 'Contract link emailed to '.count($recipients).' recipient(s).');
    }

    public function pdf(Contract $contract, ContractPdfRenderer $renderer): HttpResponse
    {
        $this->authorize('view', $contract);

        $contents = $renderer->render($contract);
        $filename = $renderer->filenameFor($contract);
        $isPdf = ! config('services.pdf.fake');

        return response($contents, 200, [
            'Content-Type' => $isPdf ? 'application/pdf' : 'text/html; charset=UTF-8',
            'Content-Disposition' => $isPdf
                ? 'inline; filename="'.$filename.'"'
                : 'inline',
        ]);
    }
}

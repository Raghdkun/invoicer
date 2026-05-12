<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Enums\SignerType;
use App\Http\Requests\StorePortalContractSignatureRequest;
use App\Models\Contract;
use App\Models\PortalAccess;
use App\Models\Project;
use App\Services\ContractPdfRenderer;
use App\Services\ProjectReportPdfRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public, signed-URL endpoints for clients. The `signed` route middleware
 * gates every action — no auth, no session login. The model is resolved
 * without the tenant global scope because there is no auth context.
 */
class PortalController extends Controller
{
    public function showProject(Request $request, int $project): Response
    {
        $project = Project::query()
            ->withoutGlobalScopes()
            ->with(['team:id,name,profile_legal_name', 'clients:id,name', 'categories.features'])
            ->findOrFail($project);

        $this->recordAccess($request, $project, 'view');

        $expires = Carbon::createFromTimestamp((int) $request->query('expires', Carbon::now()->addDays(30)->timestamp));

        return Inertia::render('portal/project', [
            'project' => $project,
            'subtotals' => $project->categories->mapWithKeys(
                fn ($c) => [$c->id => $c->subtotal()],
            ),
            'total' => $project->total(),
            'pdf_url' => URL::temporarySignedRoute('portal.projects.pdf', $expires, ['project' => $project->id]),
        ]);
    }

    public function showProjectPdf(int $project, ProjectReportPdfRenderer $renderer): HttpResponse
    {
        $project = Project::query()->withoutGlobalScopes()->findOrFail($project);

        $contents = $renderer->render($project);
        $isPdf = ! config('services.pdf.fake');

        return response($contents, 200, [
            'Content-Type' => $isPdf ? 'application/pdf' : 'text/html; charset=UTF-8',
            'Content-Disposition' => $isPdf
                ? 'inline; filename="'.$renderer->filenameFor($project).'"'
                : 'inline',
        ]);
    }

    public function showContract(int $contract, Request $request): Response
    {
        $contract = Contract::query()
            ->withoutGlobalScopes()
            ->with(['project:id,name', 'signatures', 'team:id,name,profile_legal_name'])
            ->findOrFail($contract);

        $this->recordAccess($request, $contract, 'view');

        $expires = Carbon::createFromTimestamp((int) $request->query('expires', Carbon::now()->addDays(30)->timestamp));

        return Inertia::render('portal/contract', [
            'contract' => $contract,
            'admin_signature' => $contract->signatureBy(SignerType::Admin),
            'client_signature' => $contract->signatureBy(SignerType::Client),
            'can_sign' => $this->canClientSign($contract),
            'pdf_url' => URL::temporarySignedRoute('portal.contracts.pdf', $expires, ['contract' => $contract->id]),
            'sign_url' => URL::temporarySignedRoute('portal.contracts.sign', $expires, ['contract' => $contract->id]),
        ]);
    }

    public function showContractPdf(int $contract, ContractPdfRenderer $renderer): HttpResponse
    {
        $contract = Contract::query()->withoutGlobalScopes()->findOrFail($contract);

        $contents = $renderer->render($contract);
        $isPdf = ! config('services.pdf.fake');

        return response($contents, 200, [
            'Content-Type' => $isPdf ? 'application/pdf' : 'text/html; charset=UTF-8',
            'Content-Disposition' => $isPdf
                ? 'inline; filename="'.$renderer->filenameFor($contract).'"'
                : 'inline',
        ]);
    }

    public function signContract(
        StorePortalContractSignatureRequest $request,
        int $contract,
    ): RedirectResponse {
        $contract = Contract::query()->withoutGlobalScopes()->findOrFail($contract);

        abort_unless($this->canClientSign($contract), 403, 'Contract is not available for client signing.');

        $data = $request->validated();

        DB::transaction(function () use ($contract, $data, $request): void {
            $contract->signatures()->create([
                'signer_type' => SignerType::Client->value,
                'signer_name' => $data['signer_name'],
                'signature_image' => $data['signature_image'],
                'signed_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            ]);

            $contract->refresh();
            $contract->recomputeStatusFromSignatures();

            $this->recordAccess($request, $contract, 'sign');
        });

        return back()->with('success', 'Thank you — your signature was recorded.');
    }

    /**
     * Client may sign only when the contract is past Draft, not Void, and not
     * yet client-signed.
     */
    private function canClientSign(Contract $contract): bool
    {
        if (in_array($contract->status, [ContractStatus::Draft, ContractStatus::Void], true)) {
            return false;
        }

        return $contract->signatures()
            ->where('signer_type', SignerType::Client->value)
            ->doesntExist();
    }

    private function recordAccess(Request $request, Project|Contract $subject, string $action): void
    {
        PortalAccess::create([
            'team_id' => $subject->team_id,
            'subject_type' => $subject::class,
            'subject_id' => $subject->id,
            'action' => $action,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            'accessed_at' => now(),
        ]);
    }
}

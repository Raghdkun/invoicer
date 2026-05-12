<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\SignerType;
use App\Mail\ClientContractInvitation;
use App\Mail\ClientProjectInvitation;
use App\Models\Category;
use App\Models\Client;
use App\Models\Contract;
use App\Models\ContractSignature;
use App\Models\Feature;
use App\Models\Project;
use App\Models\User;
use App\Services\PortalLinkGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ClientPortalTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_DATA_URL = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    public function test_portal_project_route_requires_signed_url(): void
    {
        $project = Project::factory()->forTeam(\App\Models\Team::factory()->create())->create();

        $this->get(route('portal.projects.show', $project))
            ->assertForbidden();
    }

    public function test_signed_portal_project_url_renders_read_only_view(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create([
            'name' => 'Acme Platform',
            'currency' => 'USD',
        ]);
        $category = Category::factory()->forProject($project)->create();
        Feature::factory()->forCategory($category)->create([
            'name_en' => 'Login flow',
            'name_ar' => 'تدفق تسجيل الدخول',
            'price' => 250,
        ]);

        $url = app(PortalLinkGenerator::class)->projectUrl($project);

        $this->get($url)
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page->component('portal/project')
                    ->where('project.name', 'Acme Platform')
                    ->where('project.categories.0.features.0.name_en', 'Login flow')
                    ->where('total', 250)
            );
    }

    public function test_portal_project_pdf_is_accessible_with_its_own_signed_url(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create(['name' => 'Acme']);

        // The view supplies a separate signed URL for the PDF route — fetch it.
        $url = app(PortalLinkGenerator::class)->projectUrl($project);
        $response = $this->get($url);
        $pdfUrl = $response->viewData('page')['props']['pdf_url'];

        $this->get($pdfUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8') // PDF_FAKE=true in tests
            ->assertSee('Acme', false);
    }

    public function test_portal_contract_view_lets_client_sign_when_status_is_sent(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $contract = Contract::factory()->forProject($project)->sent()->create([
            'title' => 'Service Agreement',
        ]);

        $url = app(PortalLinkGenerator::class)->contractUrl($contract);

        $response = $this->get($url);
        $response->assertOk();
        $response->assertInertia(
            fn ($page) => $page->component('portal/contract')
                ->where('can_sign', true)
                ->has('sign_url')
        );
    }

    public function test_client_can_submit_signature_via_signed_url(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $contract = Contract::factory()->forProject($project)->sent()->create();

        // Admin already signed; client signature should bring it to fully_signed.
        ContractSignature::factory()->forContract($contract)->create([
            'signer_type' => SignerType::Admin,
        ]);
        $contract->refresh();

        // Pull the sign_url from the view's props.
        $viewUrl = app(PortalLinkGenerator::class)->contractUrl($contract);
        $props = $this->get($viewUrl)->viewData('page')['props'];
        $signUrl = $props['sign_url'];

        $this->post($signUrl, [
            'signer_name' => 'Jane Client',
            'signature_image' => self::PNG_DATA_URL,
        ])->assertRedirect();

        $fresh = $contract->fresh();
        $this->assertSame(ContractStatus::FullySigned, $fresh->status);
        $this->assertSame(
            'Jane Client',
            $fresh->signatureBy(SignerType::Client)->signer_name,
        );
    }

    public function test_unsigned_sign_endpoint_is_forbidden(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $contract = Contract::factory()->forProject($project)->sent()->create();

        $this->post(route('portal.contracts.sign', $contract), [
            'signer_name' => 'Hacker',
            'signature_image' => self::PNG_DATA_URL,
        ])->assertForbidden();
    }

    public function test_client_cannot_sign_a_draft_contract_through_portal(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $contract = Contract::factory()->forProject($project)->create(); // Draft

        $signUrl = $this->get(
            app(PortalLinkGenerator::class)->contractUrl($contract),
        )->viewData('page')['props']['sign_url'];

        $this->post($signUrl, [
            'signer_name' => 'Jane',
            'signature_image' => self::PNG_DATA_URL,
        ])->assertForbidden();
    }

    public function test_client_cannot_sign_twice(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $contract = Contract::factory()->forProject($project)->sent()->create();
        ContractSignature::factory()->forContract($contract)->create([
            'signer_type' => SignerType::Client,
        ]);

        $signUrl = $this->get(
            app(PortalLinkGenerator::class)->contractUrl($contract),
        )->viewData('page')['props']['sign_url'];

        $this->post($signUrl, [
            'signer_name' => 'Jane',
            'signature_image' => self::PNG_DATA_URL,
        ])->assertForbidden();
    }

    public function test_admin_can_email_project_link_to_clients_with_emails(): void
    {
        Mail::fake();

        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $clientWithEmail = Client::factory()->forTeam($admin->team)->create([
            'email' => 'billing@acme.test',
        ]);
        $clientWithoutEmail = Client::factory()->forTeam($admin->team)->create([
            'email' => null,
        ]);
        $project->clients()->sync([
            $clientWithEmail->id,
            $clientWithoutEmail->id,
        ]);

        $this->actingAs($admin)
            ->post(route('projects.share-link.email', $project))
            ->assertRedirect();

        Mail::assertSent(ClientProjectInvitation::class, function ($mail) use ($project) {
            return $mail->project->is($project)
                && str_contains($mail->signedUrl, '/portal/projects/'.$project->id);
        });
        Mail::assertSent(ClientProjectInvitation::class, 1); // only the email-having client
    }

    public function test_admin_gets_error_when_no_client_has_email(): void
    {
        Mail::fake();

        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();

        $this->actingAs($admin)
            ->post(route('projects.share-link.email', $project))
            ->assertSessionHasErrors('email');

        Mail::assertNothingSent();
    }

    public function test_admin_can_email_contract_link(): void
    {
        Mail::fake();

        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $client = Client::factory()->forTeam($admin->team)->create([
            'email' => 'client@example.test',
        ]);
        $project->clients()->sync([$client->id]);
        $contract = Contract::factory()->forProject($project)->create();

        $this->actingAs($admin)
            ->post(route('contracts.share-link.email', $contract))
            ->assertRedirect();

        Mail::assertSent(ClientContractInvitation::class, function ($mail) use ($contract) {
            return $mail->contract->is($contract)
                && str_contains($mail->signedUrl, '/portal/contracts/'.$contract->id);
        });
    }
}

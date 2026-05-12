<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\SignerType;
use App\Models\Client;
use App\Models\Contract;
use App\Models\ContractSignature;
use App\Models\ContractTemplate;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractCrudTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_DATA_URL = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Software Development Agreement',
            'body' => '<p>Body for {{ project.name }} - {{ client.name }}</p>',
            'dev_team_name' => 'PNE United',
            'dev_team_email' => 'pmd@pneunited.com',
            'dev_team_phone' => '+963 11 555 0101',
            'dev_team_address' => 'Damascus, Syria',
            'client_name' => 'Acme Corp',
            'client_phone' => '+963 11 555 0202',
            'client_address' => 'Damascus, Syria',
        ], $overrides);
    }

    public function test_admin_can_create_contract_and_body_is_rendered_immutably(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create(['name' => 'Acme Platform']);

        $this->actingAs($admin)
            ->post(route('projects.contracts.store', $project), $this->payload())
            ->assertRedirect();

        $contract = Contract::firstOrFail();
        $this->assertSame(1, $contract->version);
        $this->assertSame(ContractStatus::Draft, $contract->status);
        $this->assertStringContainsString('Acme Platform', $contract->body);
        $this->assertStringContainsString('Acme Corp', $contract->body);
        $this->assertStringNotContainsString('{{ project.name }}', $contract->body);
    }

    public function test_versions_auto_increment_per_project(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();

        $this->actingAs($admin)
            ->post(route('projects.contracts.store', $project), $this->payload());
        $this->actingAs($admin)
            ->post(route('projects.contracts.store', $project), $this->payload(['title' => 'v2']));

        $versions = Contract::orderBy('id')->pluck('version')->all();
        $this->assertSame([1, 2], $versions);
    }

    public function test_template_id_must_belong_to_team(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $foreignTemplate = ContractTemplate::factory()->create(); // its own team

        $this->actingAs($admin)
            ->post(route('projects.contracts.store', $project), $this->payload([
                'contract_template_id' => $foreignTemplate->id,
            ]))
            ->assertSessionHasErrors('contract_template_id');
    }

    public function test_draft_contracts_are_editable(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $contract = Contract::factory()->forProject($project)->create();

        $this->actingAs($admin)
            ->patch(route('contracts.update', $contract), $this->payload(['title' => 'Updated']))
            ->assertRedirect();

        $this->assertSame('Updated', $contract->fresh()->title);
    }

    public function test_sent_contracts_cannot_be_updated(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $contract = Contract::factory()->forProject($project)->sent()->create();

        $this->actingAs($admin)
            ->patch(route('contracts.update', $contract), $this->payload())
            ->assertForbidden();
    }

    public function test_mark_sent_transitions_draft_to_sent(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $contract = Contract::factory()->forProject($project)->create();

        $this->actingAs($admin)
            ->post(route('contracts.send', $contract))
            ->assertRedirect();

        $this->assertSame(ContractStatus::Sent, $contract->fresh()->status);
    }

    public function test_admin_can_sign_sent_contract_and_status_moves_to_partially_signed(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $contract = Contract::factory()->forProject($project)->sent()->create();

        $this->actingAs($admin)
            ->post(route('contracts.signatures.store', $contract), [
                'signer_name' => 'Raghd',
                'signature_image' => self::PNG_DATA_URL,
            ])
            ->assertRedirect();

        $fresh = $contract->fresh()->load('signatures');
        $this->assertCount(1, $fresh->signatures);
        $this->assertSame(SignerType::Admin, $fresh->signatures->first()->signer_type);
        $this->assertSame(ContractStatus::PartiallySigned, $fresh->status);
    }

    public function test_admin_cannot_sign_draft_contract(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $contract = Contract::factory()->forProject($project)->create(); // Draft

        $this->actingAs($admin)
            ->post(route('contracts.signatures.store', $contract), [
                'signer_name' => 'Raghd',
                'signature_image' => self::PNG_DATA_URL,
            ])
            ->assertForbidden();
    }

    public function test_admin_can_sign_only_once(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $contract = Contract::factory()->forProject($project)->sent()->create();

        ContractSignature::factory()
            ->forContract($contract)
            ->create(['signer_type' => SignerType::Admin]);

        $this->actingAs($admin)
            ->post(route('contracts.signatures.store', $contract), [
                'signer_name' => 'Raghd',
                'signature_image' => self::PNG_DATA_URL,
            ])
            ->assertForbidden();
    }

    public function test_both_signatures_move_contract_to_fully_signed(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $contract = Contract::factory()->forProject($project)->sent()->create();

        ContractSignature::factory()->forContract($contract)->create([
            'signer_type' => SignerType::Admin,
        ]);
        ContractSignature::factory()->forContract($contract)->create([
            'signer_type' => SignerType::Client,
        ]);

        $contract->load('signatures');
        $contract->recomputeStatusFromSignatures();

        $this->assertSame(ContractStatus::FullySigned, $contract->fresh()->status);
    }

    public function test_void_locks_the_contract(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $contract = Contract::factory()->forProject($project)->sent()->create();

        $this->actingAs($admin)
            ->post(route('contracts.void', $contract))
            ->assertRedirect();

        $this->assertSame(ContractStatus::Void, $contract->fresh()->status);
    }

    public function test_cross_team_contract_returns_404(): void
    {
        $admin = User::factory()->withTeam()->create();
        $foreignProject = Project::factory()->forTeam(Team::factory()->create())->create();
        $foreignContract = Contract::factory()->forProject($foreignProject)->create();

        $this->actingAs($admin)
            ->get(route('contracts.show', $foreignContract))
            ->assertNotFound();
    }

    public function test_contract_pdf_renders_with_signatures_visible(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create(['name' => 'Acme']);
        $contract = Contract::factory()->forProject($project)->sent()->create([
            'title' => 'Service Agreement',
            'body' => '<p>Hello {{ never resolved }}</p>',
        ]);
        ContractSignature::factory()->forContract($contract)->create([
            'signer_type' => SignerType::Admin,
            'signer_name' => 'Raghd Owner',
        ]);

        $response = $this->actingAs($admin)->get(route('contracts.pdf', $contract));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $response->assertSee('Service Agreement', false);
        $response->assertSee('Raghd Owner', false);
        $response->assertSee('Acme', false);
        $response->assertSee('Awaiting signature', false); // Client side not signed yet
    }

    public function test_pre_fill_dev_team_uses_team_profile(): void
    {
        $admin = User::factory()->withTeam()->create();
        $admin->team->update([
            'profile_legal_name' => 'PNE Legal LLC',
            'profile_email' => 'legal@pneunited.com',
        ]);
        $project = Project::factory()->forTeam($admin->team)->create();
        Client::factory()->forTeam($admin->team)->create();

        $this->actingAs($admin)
            ->get(route('projects.contracts.create', $project))
            ->assertInertia(
                fn ($page) => $page->component('contracts/create')
                    ->where('dev_team_defaults.name', 'PNE Legal LLC')
                    ->where('dev_team_defaults.email', 'legal@pneunited.com')
            );
    }
}

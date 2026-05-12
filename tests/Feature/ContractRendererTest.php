<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Client;
use App\Models\Feature;
use App\Models\Project;
use App\Models\User;
use App\Services\ContractRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractRendererTest extends TestCase
{
    use RefreshDatabase;

    public function test_renders_project_and_team_placeholders(): void
    {
        $admin = User::factory()->withTeam()->create();
        $admin->team->update([
            'profile_legal_name' => 'PNE United Ltd.',
            'profile_email' => 'hello@pneunited.com',
            'profile_phone' => '+963 11 555 0101',
        ]);
        $client = Client::factory()->forTeam($admin->team)->create([
            'name' => 'Acme Corp',
            'phone' => '+963 11 555 0202',
        ]);
        $project = Project::factory()->forTeam($admin->team)->create([
            'name' => 'Acme Platform',
            'currency' => 'USD',
        ]);
        $project->clients()->attach($client);

        $body = '{{ project.name }} — {{ client.name }} — {{ dev_team.name }} — {{ contract.version }}';

        $renderer = app(ContractRenderer::class);
        $rendered = $renderer->render($body, $project, $admin->team, [], 2);

        $this->assertSame('Acme Platform — Acme Corp — PNE United Ltd. — 2', $rendered);
    }

    public function test_features_table_placeholder_emits_html_table(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create(['currency' => 'USD']);
        $cat = Category::factory()->forProject($project)->create(['name' => 'Backend']);
        Feature::factory()->forCategory($cat)->create([
            'name_en' => 'Auth',
            'name_ar' => 'المصادقة',
            'price' => 500,
        ]);

        $renderer = app(ContractRenderer::class);
        $rendered = $renderer->render(
            'Scope: {{ features_table }} Total: {{ total }}',
            $project,
            $admin->team,
            [],
            1,
        );

        $this->assertStringContainsString('<table', $rendered);
        $this->assertStringContainsString('Auth', $rendered);
        $this->assertStringContainsString('المصادقة', $rendered);
        $this->assertStringContainsString('500.00 USD', $rendered);
    }

    public function test_overrides_take_precedence_over_project_data(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();

        $rendered = app(ContractRenderer::class)->render(
            '{{ dev_team.name }} / {{ client.name }}',
            $project,
            $admin->team,
            [
                'dev_team' => ['name' => 'Override Inc.'],
                'client' => ['name' => 'New Client'],
            ],
        );

        $this->assertSame('Override Inc. / New Client', $rendered);
    }

    public function test_default_template_body_loads_from_blade(): void
    {
        $body = app(ContractRenderer::class)->defaultTemplateBody();

        $this->assertStringContainsString('Software Development Agreement', $body);
        $this->assertStringContainsString('{{ project.name }}', $body);
        $this->assertStringContainsString('اتفاقية تطوير برمجيات', $body);
    }
}

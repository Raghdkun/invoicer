<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Client;
use App\Models\Feature;
use App\Models\Invoice;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * In tests, `services.pdf.fake` is set to true via phpunit.xml so the
 * renderer returns HTML instead of invoking Chromium. This keeps the
 * suite hermetic and fast.
 */
class PdfRenderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_pdf_route_renders_html_with_items_and_totals(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create([
            'name' => 'Acme Project',
            'currency' => 'USD',
        ]);
        $category = Category::factory()->forProject($project)->create();
        $features = collect([
            Feature::factory()->forCategory($category)->create([
                'name_en' => 'Login flow',
                'name_ar' => 'تدفق تسجيل الدخول',
                'price' => 200,
            ]),
            Feature::factory()->forCategory($category)->create([
                'name_en' => 'Dashboard',
                'name_ar' => 'لوحة التحكم',
                'price' => 800,
            ]),
        ]);

        $this->actingAs($admin)->post(route('projects.invoices.store', $project), [
            'issue_date' => '2026-05-12',
            'feature_ids' => $features->pluck('id')->all(),
            'milestones' => [
                ['name' => 'Upfront', 'amount' => 500, 'due_date' => '2026-05-20'],
            ],
        ]);

        $invoice = Invoice::firstOrFail();

        $response = $this->actingAs($admin)->get(route('invoices.pdf', $invoice));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $response->assertSee('Invoice INV-2026-001', false);
        $response->assertSee('Acme Project', false);
        $response->assertSee('Login flow', false);
        $response->assertSee('تدفق تسجيل الدخول', false);
        $response->assertSee('Dashboard', false);
        $response->assertSee('لوحة التحكم', false);
        $response->assertSee('1,000.00 USD', false);
        $response->assertSee('Upfront', false);
    }

    public function test_invoice_pdf_shows_discount_line_when_present(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $category = Category::factory()->forProject($project)->create();
        $feature = Feature::factory()->forCategory($category)->create(['price' => 500]);

        $this->actingAs($admin)->post(route('projects.invoices.store', $project), [
            'issue_date' => '2026-05-12',
            'feature_ids' => [$feature->id],
            'discount_type' => 'amount',
            'discount_value' => 50,
            'discount_label' => 'Early bird',
        ]);

        $invoice = Invoice::firstOrFail();

        $this->actingAs($admin)
            ->get(route('invoices.pdf', $invoice))
            ->assertSee('Discount')
            ->assertSee('Early bird', false)
            ->assertSee('50.00 USD', false)
            ->assertSee('450.00 USD', false); // total
    }

    public function test_cross_team_invoice_pdf_returns_404(): void
    {
        $admin = User::factory()->withTeam()->create();
        $otherProject = Project::factory()->forTeam(Team::factory()->create())->create();
        $foreignInvoice = Invoice::factory()->forProject($otherProject)->create();

        $this->actingAs($admin)
            ->get(route('invoices.pdf', $foreignInvoice))
            ->assertNotFound();
    }

    public function test_project_report_pdf_includes_categories_features_and_grand_total(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create([
            'name' => 'SyriaTech Platform',
            'description' => 'Bilingual SaaS for local market',
        ]);

        $backend = Category::factory()->forProject($project)->create(['name' => 'Backend']);
        Feature::factory()->forCategory($backend)->create(['name_en' => 'Auth', 'price' => 300]);
        Feature::factory()->forCategory($backend)->create(['name_en' => 'Billing', 'price' => 700]);
        $frontend = Category::factory()->forProject($project)->create(['name' => 'Frontend']);
        Feature::factory()->forCategory($frontend)->create(['name_en' => 'Dashboard', 'price' => 500]);

        $client = Client::factory()->forTeam($admin->team)->create(['name' => 'Damascus Co']);
        $project->clients()->sync([$client->id]);

        $response = $this->actingAs($admin)
            ->get(route('projects.report.pdf', $project));

        $response->assertOk();
        $response->assertSee('SyriaTech Platform', false);
        $response->assertSee('Bilingual SaaS for local market', false);
        $response->assertSee('Damascus Co', false);
        $response->assertSee('Backend', false);
        $response->assertSee('Frontend', false);
        $response->assertSee('Auth', false);
        $response->assertSee('300.00 USD', false);
        $response->assertSee('1,500.00 USD', false); // grand total
    }

    public function test_pdf_routes_blocked_for_client_role(): void
    {
        $team = Team::factory()->create();
        $clientUser = User::factory()->client()->forTeam($team)->create();
        $project = Project::factory()->forTeam($team)->create();
        $invoice = Invoice::factory()->forProject($project)->create();

        $this->actingAs($clientUser)
            ->get(route('invoices.pdf', $invoice))
            ->assertForbidden();

        $this->actingAs($clientUser)
            ->get(route('projects.report.pdf', $project))
            ->assertForbidden();
    }
}

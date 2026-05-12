<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardKpiTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_returns_kpis_and_recent_items(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        Client::factory()->forTeam($admin->team)->count(2)->create();

        $sentInvoice = Invoice::factory()->forProject($project)->sent()->create([
            'subtotal' => 1000,
            'total' => 1000,
        ]);
        Payment::factory()->forInvoice($sentInvoice)->create([
            'amount' => 400,
            'paid_at' => now(),
        ]);

        Invoice::factory()->forProject($project)->create(['total' => 500]); // draft

        Contract::factory()->forProject($project)->sent()->create();

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('dashboard')
            ->where('kpis.outstanding_balance', 600)  // 1000 total - 400 paid
            ->where('kpis.paid_this_month', 400)
            ->where('kpis.clients', 2)
            ->where('kpis.draft_invoices', 1)
            ->where('kpis.pending_contracts', 1)
            ->has('recent_invoices', 2)
            ->has('recent_contracts', 1)
        );
    }

    public function test_dashboard_kpis_are_team_scoped(): void
    {
        $admin = User::factory()->withTeam()->create();
        $otherTeamProject = Project::factory()->create();
        Invoice::factory()->forProject($otherTeamProject)->sent()->create([
            'total' => 9999,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertInertia(
            fn ($page) => $page->where('kpis.outstanding_balance', 0),
        );
    }

    public function test_paid_invoice_status_is_not_counted_in_outstanding(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        Invoice::factory()->forProject($project)->create([
            'status' => InvoiceStatus::Paid,
            'total' => 5000,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('kpis.outstanding_balance', 0));
    }
}

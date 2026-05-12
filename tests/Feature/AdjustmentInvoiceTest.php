<?php

namespace Tests\Feature;

use App\Enums\AdjustmentStatus;
use App\Enums\InvoiceType;
use App\Models\Adjustment;
use App\Models\Category;
use App\Models\Feature;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdjustmentInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_bundle_proposed_adjustments_into_an_invoice(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();

        $a1 = Adjustment::factory()->forProject($project)->create([
            'name_en' => 'Extra widget',
            'name_ar' => 'عنصر إضافي',
            'price' => 300,
        ]);
        $a2 = Adjustment::factory()->forProject($project)->create([
            'name_en' => 'Onboarding refresh',
            'name_ar' => 'تحديث الإعداد',
            'price' => 200,
        ]);

        $this->actingAs($admin)
            ->post(route('projects.adjustment-invoices.store', $project), [
                'issue_date' => '2026-06-01',
                'adjustment_ids' => [$a1->id, $a2->id],
            ])
            ->assertRedirect();

        $invoice = Invoice::firstOrFail();
        $this->assertSame(InvoiceType::Adjustment, $invoice->type);
        $this->assertSame('500.00', $invoice->subtotal);
        $this->assertSame('500.00', $invoice->total);
        $this->assertCount(2, $invoice->items);
        $this->assertSame('Extra widget', $invoice->items[0]->name_en);

        $this->assertSame(AdjustmentStatus::Invoiced, $a1->fresh()->status);
        $this->assertSame($invoice->id, $a1->fresh()->invoice_id);
        $this->assertSame(AdjustmentStatus::Invoiced, $a2->fresh()->status);
    }

    public function test_remove_kind_adjustments_can_yield_a_zero_total(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $cat = Category::factory()->forProject($project)->create();
        $feature = Feature::factory()->forCategory($cat)->create(['price' => 500]);

        $add = Adjustment::factory()->forProject($project)->create(['price' => 300]);
        $removal = Adjustment::factory()->forProject($project)->create([
            'kind' => 'remove',
            'source_feature_id' => $feature->id,
            'price' => -500,
        ]);

        $this->actingAs($admin)
            ->post(route('projects.adjustment-invoices.store', $project), [
                'issue_date' => '2026-06-01',
                'adjustment_ids' => [$add->id, $removal->id],
            ])
            ->assertRedirect();

        $invoice = Invoice::firstOrFail();
        $this->assertSame('-200.00', $invoice->subtotal);
        // Total clamped at 0 — a negative-net adjustment isn't billable as-is.
        $this->assertSame('0.00', $invoice->total);
    }

    public function test_cannot_invoice_already_invoiced_adjustment(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $adjustment = Adjustment::factory()->forProject($project)->create([
            'status' => AdjustmentStatus::Invoiced,
        ]);

        $this->actingAs($admin)
            ->post(route('projects.adjustment-invoices.store', $project), [
                'issue_date' => '2026-06-01',
                'adjustment_ids' => [$adjustment->id],
            ])
            ->assertSessionHasErrors('adjustment_ids.0');
    }

    public function test_cannot_invoice_adjustment_from_another_project(): void
    {
        $admin = User::factory()->withTeam()->create();
        $projectA = Project::factory()->forTeam($admin->team)->create();
        $projectB = Project::factory()->forTeam($admin->team)->create();
        $adjustmentOfB = Adjustment::factory()->forProject($projectB)->create();

        $this->actingAs($admin)
            ->post(route('projects.adjustment-invoices.store', $projectA), [
                'issue_date' => '2026-06-01',
                'adjustment_ids' => [$adjustmentOfB->id],
            ])
            ->assertSessionHasErrors('adjustment_ids.0');
    }

    public function test_adjustment_invoice_shares_per_year_numbering_with_initial(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $cat = Category::factory()->forProject($project)->create();
        $f = Feature::factory()->forCategory($cat)->create(['price' => 1000]);
        $adjustment = Adjustment::factory()->forProject($project)->create(['price' => 200]);

        // Initial invoice
        $this->actingAs($admin)->post(route('projects.invoices.store', $project), [
            'issue_date' => '2026-06-01',
            'feature_ids' => [$f->id],
        ]);

        // Adjustment invoice
        $this->actingAs($admin)->post(route('projects.adjustment-invoices.store', $project), [
            'issue_date' => '2026-06-15',
            'adjustment_ids' => [$adjustment->id],
        ]);

        $numbers = Invoice::orderBy('id')->pluck('number')->all();
        $this->assertSame(['INV-2026-001', 'INV-2026-002'], $numbers);
    }
}

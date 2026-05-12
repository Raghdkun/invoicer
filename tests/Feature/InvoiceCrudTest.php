<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Category;
use App\Models\Feature;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceCrudTest extends TestCase
{
    use RefreshDatabase;

    private function projectWithFeatures(User $admin, int $count = 2): array
    {
        $project = Project::factory()->forTeam($admin->team)->create();
        $category = Category::factory()->forProject($project)->create();
        $features = collect();
        for ($i = 0; $i < $count; $i++) {
            $features->push(
                Feature::factory()->forCategory($category)->create(['price' => 100 * ($i + 1)]),
            );
        }

        return [$project, $features];
    }

    public function test_admin_can_create_invoice_with_feature_snapshot(): void
    {
        $admin = User::factory()->withTeam()->create();
        [$project, $features] = $this->projectWithFeatures($admin);

        $response = $this->actingAs($admin)
            ->post(route('projects.invoices.store', $project), [
                'issue_date' => '2026-05-12',
                'feature_ids' => $features->pluck('id')->all(),
            ]);

        $response->assertRedirect();

        $invoice = Invoice::first();
        $this->assertSame('INV-2026-001', $invoice->number);
        $this->assertSame(InvoiceStatus::Draft, $invoice->status);
        $this->assertSame('300.00', $invoice->subtotal);
        $this->assertSame('300.00', $invoice->total);
        $this->assertSame('0.00', $invoice->discount_amount);
        $this->assertCount(2, $invoice->items);
        $this->assertSame($features[0]->name_en, $invoice->items[0]->name_en);
    }

    public function test_invoice_items_are_immutable_after_feature_edit(): void
    {
        $admin = User::factory()->withTeam()->create();
        [$project, $features] = $this->projectWithFeatures($admin);

        $this->actingAs($admin)->post(route('projects.invoices.store', $project), [
            'issue_date' => '2026-05-12',
            'feature_ids' => $features->pluck('id')->all(),
        ]);

        $features[0]->update(['name_en' => 'Renamed', 'price' => 9999]);

        $invoice = Invoice::first()->fresh('items');
        $this->assertNotSame('Renamed', $invoice->items[0]->name_en);
        $this->assertSame('100.00', $invoice->items[0]->price);
        $this->assertSame('300.00', $invoice->total);
    }

    public function test_percent_discount_reduces_total(): void
    {
        $admin = User::factory()->withTeam()->create();
        [$project, $features] = $this->projectWithFeatures($admin);

        $this->actingAs($admin)->post(route('projects.invoices.store', $project), [
            'issue_date' => '2026-05-12',
            'feature_ids' => $features->pluck('id')->all(),
            'discount_type' => 'percent',
            'discount_value' => 10,
            'discount_label' => 'Loyalty',
        ])->assertRedirect();

        $invoice = Invoice::first();
        $this->assertSame('300.00', $invoice->subtotal);
        $this->assertSame('30.00', $invoice->discount_amount);
        $this->assertSame('270.00', $invoice->total);
        $this->assertSame('Loyalty', $invoice->discount_label);
    }

    public function test_amount_discount_reduces_total(): void
    {
        $admin = User::factory()->withTeam()->create();
        [$project, $features] = $this->projectWithFeatures($admin);

        $this->actingAs($admin)->post(route('projects.invoices.store', $project), [
            'issue_date' => '2026-05-12',
            'feature_ids' => $features->pluck('id')->all(),
            'discount_type' => 'amount',
            'discount_value' => 50,
        ])->assertRedirect();

        $invoice = Invoice::first();
        $this->assertSame('250.00', $invoice->total);
    }

    public function test_milestones_are_created_with_invoice(): void
    {
        $admin = User::factory()->withTeam()->create();
        [$project, $features] = $this->projectWithFeatures($admin);

        $this->actingAs($admin)->post(route('projects.invoices.store', $project), [
            'issue_date' => '2026-05-12',
            'feature_ids' => $features->pluck('id')->all(),
            'milestones' => [
                ['name' => 'Upfront', 'amount' => 150, 'due_date' => '2026-05-15'],
                ['name' => 'Delivery', 'amount' => 150],
            ],
        ])->assertRedirect();

        $invoice = Invoice::first();
        $this->assertCount(2, $invoice->milestones);
        $this->assertSame('Upfront', $invoice->milestones[0]->name);
        $this->assertSame(0, $invoice->milestones[0]->position);
        $this->assertSame(1, $invoice->milestones[1]->position);
    }

    public function test_cannot_invoice_with_features_from_another_team(): void
    {
        $admin = User::factory()->withTeam()->create();
        [$project, $_] = $this->projectWithFeatures($admin);

        $otherTeam = Team::factory()->create();
        $otherProject = Project::factory()->forTeam($otherTeam)->create();
        $otherCategory = Category::factory()->forProject($otherProject)->create();
        $foreignFeature = Feature::factory()->forCategory($otherCategory)->create();

        $this->actingAs($admin)
            ->post(route('projects.invoices.store', $project), [
                'issue_date' => '2026-05-12',
                'feature_ids' => [$foreignFeature->id],
            ])
            ->assertSessionHasErrors('feature_ids.0');
    }

    public function test_cannot_invoice_with_feature_from_a_different_project_in_same_team(): void
    {
        $admin = User::factory()->withTeam()->create();
        [$projectA, $featuresA] = $this->projectWithFeatures($admin);
        [$projectB, $featuresB] = $this->projectWithFeatures($admin);

        $this->actingAs($admin)
            ->post(route('projects.invoices.store', $projectA), [
                'issue_date' => '2026-05-12',
                'feature_ids' => [$featuresB[0]->id],
            ])
            ->assertSessionHasErrors('feature_ids.0');
    }

    public function test_mark_sent_transitions_draft_to_sent(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $invoice = Invoice::factory()->forProject($project)->create();

        $this->actingAs($admin)
            ->post(route('invoices.send', $invoice))
            ->assertRedirect();

        $this->assertSame(InvoiceStatus::Sent, $invoice->fresh()->status);
    }

    public function test_void_transitions_any_status_to_void(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $invoice = Invoice::factory()->forProject($project)->sent()->create();

        $this->actingAs($admin)
            ->post(route('invoices.void', $invoice))
            ->assertRedirect();

        $this->assertSame(InvoiceStatus::Void, $invoice->fresh()->status);
    }

    public function test_sent_invoices_cannot_be_updated(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $invoice = Invoice::factory()->forProject($project)->sent()->create();

        $this->actingAs($admin)
            ->patch(route('invoices.update', $invoice), [
                'issue_date' => '2026-05-12',
                'notes' => 'should not save',
            ])
            ->assertForbidden();
    }

    public function test_sent_invoices_cannot_be_deleted(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $invoice = Invoice::factory()->forProject($project)->sent()->create();

        $this->actingAs($admin)
            ->delete(route('invoices.destroy', $invoice))
            ->assertForbidden();
    }

    public function test_cross_team_invoice_returns_404(): void
    {
        $admin = User::factory()->withTeam()->create();
        $otherTeam = Team::factory()->create();
        $otherProject = Project::factory()->forTeam($otherTeam)->create();
        $foreignInvoice = Invoice::factory()->forProject($otherProject)->create();

        $this->actingAs($admin)
            ->get(route('invoices.show', $foreignInvoice))
            ->assertNotFound();
    }
}

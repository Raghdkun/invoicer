<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\MilestoneStatus;
use App\Models\Invoice;
use App\Models\Milestone;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private function sentInvoice(User $admin, float $total = 1000): Invoice
    {
        $project = Project::factory()->forTeam($admin->team)->create();

        return Invoice::factory()
            ->forProject($project)
            ->sent()
            ->create(['subtotal' => $total, 'total' => $total]);
    }

    public function test_partial_payment_moves_invoice_to_partial(): void
    {
        $admin = User::factory()->withTeam()->create();
        $invoice = $this->sentInvoice($admin, 1000);

        $this->actingAs($admin)
            ->post(route('invoices.payments.store', $invoice), [
                'amount' => 400,
                'paid_at' => '2026-05-12 10:00:00',
            ])
            ->assertRedirect();

        $this->assertSame(InvoiceStatus::Partial, $invoice->fresh()->status);
        $this->assertSame(400.0, $invoice->fresh()->paidAmount());
    }

    public function test_full_payment_moves_invoice_to_paid(): void
    {
        $admin = User::factory()->withTeam()->create();
        $invoice = $this->sentInvoice($admin, 500);

        $this->actingAs($admin)
            ->post(route('invoices.payments.store', $invoice), [
                'amount' => 500,
                'paid_at' => '2026-05-12 10:00:00',
            ])
            ->assertRedirect();

        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
    }

    public function test_payment_against_a_milestone_marks_it_paid(): void
    {
        $admin = User::factory()->withTeam()->create();
        $invoice = $this->sentInvoice($admin, 1000);
        $milestone = Milestone::factory()->forInvoice($invoice)->create([
            'name' => 'Upfront',
            'amount' => 500,
        ]);

        $this->actingAs($admin)
            ->post(route('invoices.payments.store', $invoice), [
                'amount' => 500,
                'paid_at' => '2026-05-12 10:00:00',
                'milestone_id' => $milestone->id,
            ])
            ->assertRedirect();

        $this->assertSame(MilestoneStatus::Paid, $milestone->fresh()->status);
    }

    public function test_deleting_a_payment_demotes_status_and_unmarks_milestone(): void
    {
        $admin = User::factory()->withTeam()->create();
        $invoice = $this->sentInvoice($admin, 500);
        $milestone = Milestone::factory()->forInvoice($invoice)->create([
            'amount' => 500,
        ]);

        $this->actingAs($admin)->post(route('invoices.payments.store', $invoice), [
            'amount' => 500,
            'paid_at' => '2026-05-12 10:00:00',
            'milestone_id' => $milestone->id,
        ]);

        $payment = Payment::first();
        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);

        $this->actingAs($admin)
            ->delete(route('invoices.payments.destroy', [$invoice, $payment]))
            ->assertRedirect();

        $this->assertSame(InvoiceStatus::Sent, $invoice->fresh()->status);
        $this->assertSame(MilestoneStatus::Pending, $milestone->fresh()->status);
    }

    public function test_cannot_record_payment_on_draft_invoice(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $draft = Invoice::factory()->forProject($project)->create(); // default = Draft

        $this->actingAs($admin)
            ->post(route('invoices.payments.store', $draft), [
                'amount' => 100,
                'paid_at' => '2026-05-12 10:00:00',
            ])
            ->assertForbidden();
    }

    public function test_milestone_from_other_invoice_is_rejected(): void
    {
        $admin = User::factory()->withTeam()->create();
        $invoiceA = $this->sentInvoice($admin, 500);
        $invoiceB = $this->sentInvoice($admin, 500);
        $milestoneOfB = Milestone::factory()->forInvoice($invoiceB)->create(['amount' => 500]);

        $this->actingAs($admin)
            ->post(route('invoices.payments.store', $invoiceA), [
                'amount' => 100,
                'paid_at' => '2026-05-12 10:00:00',
                'milestone_id' => $milestoneOfB->id,
            ])
            ->assertSessionHasErrors('milestone_id');
    }
}

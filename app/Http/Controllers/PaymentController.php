<?php

namespace App\Http\Controllers;

use App\Enums\MilestoneStatus;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Invoice;
use App\Models\Milestone;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function store(StorePaymentRequest $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($invoice, $data, $request): void {
            $payment = $invoice->payments()->create([
                'team_id' => $request->user()->team_id,
                'milestone_id' => $data['milestone_id'] ?? null,
                'amount' => $data['amount'],
                'paid_at' => $data['paid_at'],
                'method' => $data['method'] ?? null,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($payment->milestone_id) {
                Milestone::query()
                    ->whereKey($payment->milestone_id)
                    ->update(['status' => MilestoneStatus::Paid->value]);
            }

            $invoice->refresh()->load('payments');
            $invoice->recomputeStatusFromPayments();
        });

        return back()->with('success', 'Payment recorded.');
    }

    public function destroy(Invoice $invoice, Payment $payment): RedirectResponse
    {
        abort_if($payment->invoice_id !== $invoice->id, 404);
        $this->authorize('delete', $payment);

        DB::transaction(function () use ($invoice, $payment): void {
            $milestoneId = $payment->milestone_id;
            $payment->delete();

            if ($milestoneId) {
                $stillPaid = $invoice->payments()
                    ->where('milestone_id', $milestoneId)
                    ->exists();
                if (! $stillPaid) {
                    Milestone::query()
                        ->whereKey($milestoneId)
                        ->update(['status' => MilestoneStatus::Pending->value]);
                }
            }

            $invoice->refresh()->load('payments');
            $invoice->recomputeStatusFromPayments();
        });

        return back()->with('success', 'Payment removed.');
    }
}

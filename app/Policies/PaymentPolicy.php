<?php

namespace App\Policies;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    /**
     * Cannot record payments against draft or void invoices.
     */
    public function create(User $user, Invoice $invoice): bool
    {
        return $user->isAdmin()
            && $user->team_id === $invoice->team_id
            && ! in_array($invoice->status, [InvoiceStatus::Draft, InvoiceStatus::Void], true);
    }

    public function delete(User $user, Payment $payment): bool
    {
        return $user->isAdmin() && $user->team_id === $payment->team_id;
    }
}

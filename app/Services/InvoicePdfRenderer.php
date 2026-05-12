<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Support\Facades\View;

class InvoicePdfRenderer
{
    /**
     * Render the invoice as PDF binary bytes. Returns the rendered HTML
     * instead when `services.pdf.fake` is true (set in the testing env).
     */
    public function render(Invoice $invoice): string
    {
        $invoice->loadMissing(['project.team', 'project.clients', 'items', 'milestones', 'payments']);

        $html = View::make('pdf.invoice', ['invoice' => $invoice])->render();

        if (config('services.pdf.fake')) {
            return $html;
        }

        return BrowsershotFactory::html($html)
            ->format('A4')
            ->margins(15, 15, 15, 15)
            ->showBackground()
            ->pdf();
    }

    public function filenameFor(Invoice $invoice): string
    {
        return $invoice->number.'.pdf';
    }
}

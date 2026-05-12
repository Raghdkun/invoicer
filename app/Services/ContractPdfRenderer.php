<?php

namespace App\Services;

use App\Enums\SignerType;
use App\Models\Contract;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

class ContractPdfRenderer
{
    public function render(Contract $contract): string
    {
        $contract->loadMissing(['project', 'signatures']);

        $html = View::make('pdf.contract', [
            'contract' => $contract,
            'admin_signature' => $contract->signatureBy(SignerType::Admin),
            'client_signature' => $contract->signatureBy(SignerType::Client),
        ])->render();

        if (config('services.pdf.fake')) {
            return $html;
        }

        return BrowsershotFactory::html($html)
            ->format('A4')
            ->margins(15, 15, 15, 15)
            ->showBackground()
            ->pdf();
    }

    public function filenameFor(Contract $contract): string
    {
        return Str::slug($contract->title)."-v{$contract->version}.pdf";
    }
}

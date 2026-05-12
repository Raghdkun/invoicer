<?php

namespace App\Mail;

use App\Models\Contract;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ClientContractInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Contract $contract,
        public string $signedUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Contract ready to review: {$this->contract->title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.client.contract-invitation',
            with: [
                'contract' => $this->contract,
                'signedUrl' => $this->signedUrl,
                'partyName' => $this->contract->dev_team_name,
            ],
        );
    }
}

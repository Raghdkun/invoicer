<?php

namespace App\Mail;

use App\Models\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ClientProjectInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Project $project,
        public string $signedUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Project shared with you: {$this->project->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.client.project-invitation',
            with: [
                'project' => $this->project,
                'signedUrl' => $this->signedUrl,
            ],
        );
    }
}

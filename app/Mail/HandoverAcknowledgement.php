<?php

namespace App\Mail;

use App\Models\AssetAssignment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class HandoverAcknowledgement extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public AssetAssignment $assignment) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Please confirm receipt: '.$this->assignment->asset->asset_tag);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.handover', with: [
            'assignment' => $this->assignment,
            'url' => URL::temporarySignedRoute('handover.show', now()->addDays(7), $this->assignment),
        ]);
    }
}

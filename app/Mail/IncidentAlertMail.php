<?php

namespace App\Mail;

use App\Models\Incident;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class IncidentAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Incident $incident,
        public string $event,
    ) {}

    public function envelope(): Envelope
    {
        $monitorName = $this->incident->monitor->name;
        $subject = $this->event === 'incident_opened'
            ? __('[KESİNTİ] :monitor çevrimdışı', ['monitor' => $monitorName])
            : __('[DÜZELDİ] :monitor yeniden çevrimiçi', ['monitor' => $monitorName]);

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.incident-alert');
    }
}

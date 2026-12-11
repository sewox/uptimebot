<?php

namespace App\Mail;

use App\Models\Incident;
use App\Models\IncidentUpdate;
use App\Models\StatusPage;
use App\Models\StatusPageSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StatusPageIncidentMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public StatusPageSubscriber $subscriber,
        public Incident $incident,
        public StatusPage $statusPage,
        public string $event,
        public ?IncidentUpdate $update = null,
    ) {
        $this->incident->loadMissing('monitor');
    }

    public function envelope(): Envelope
    {
        $monitorName = $this->incident->monitor->name;

        $subject = match ($this->event) {
            'opened' => __('[KESİNTİ] :monitor', ['monitor' => $monitorName]),
            'resolved' => __('[DÜZELDİ] :monitor', ['monitor' => $monitorName]),
            default => __('[GÜNCELLEME] :monitor', ['monitor' => $monitorName]),
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.status-page-incident');
    }
}

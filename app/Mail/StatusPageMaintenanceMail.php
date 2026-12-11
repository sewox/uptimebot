<?php

namespace App\Mail;

use App\Models\MaintenanceWindow;
use App\Models\StatusPage;
use App\Models\StatusPageSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StatusPageMaintenanceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public StatusPageSubscriber $subscriber,
        public MaintenanceWindow $window,
        public StatusPage $statusPage,
        public string $event,
    ) {
        $this->window->loadMissing('monitor');
    }

    public function envelope(): Envelope
    {
        $monitorName = $this->window->monitor->name;
        $subject = $this->event === 'started'
            ? __('[BAKIM] :monitor planlı bakım başladı', ['monitor' => $monitorName])
            : __('[BAKIM] :monitor planlı bakım tamamlandı', ['monitor' => $monitorName]);

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.status-page-maintenance');
    }
}

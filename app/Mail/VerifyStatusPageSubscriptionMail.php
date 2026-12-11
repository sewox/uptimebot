<?php

namespace App\Mail;

use App\Models\StatusPageSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerifyStatusPageSubscriptionMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public StatusPageSubscriber $subscriber)
    {
        $this->subscriber->loadMissing('statusPage');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __(':name bildirimlerini onayla', ['name' => $this->subscriber->statusPage->name]),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.status-page-verify');
    }
}

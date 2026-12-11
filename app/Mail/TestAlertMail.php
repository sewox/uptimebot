<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TestAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $channelName) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('UptimeBot test bildirimi'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.test-alert');
    }
}

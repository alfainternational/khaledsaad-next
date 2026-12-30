<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** رسائل طلب الخدمة للمشتري وللإدارة. Never carries the brief itself: it stays behind a login. */
class StoreServiceNotice extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public string $heading, public string $line, public string $action, public string $url, public string $reference) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->heading);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.store-service-notice');
    }
}

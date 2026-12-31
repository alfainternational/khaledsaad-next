<?php

namespace App\Mail;

use App\Domain\Content\Models\NewsletterSubscriber;
use App\Domain\Growth\Models\WeeklyPackage;
use App\Domain\Growth\Services\GrowthMap;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Mail\Factory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class WeeklyImpactMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly WeeklyPackage $package, public readonly string $token) {}

    /** Someone may unsubscribe between queueing and sending: the last check is here. @param Factory|\Illuminate\Contracts\Mail\Mailer $mailer */
    public function send($mailer)
    {
        if (! NewsletterSubscriber::query()->where('token', $this->token)->whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->exists()) {
            return null;
        }

        return parent::send($mailer);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->package->subject);
    }

    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<'.route('newsletter.unsubscribe', $this->token).'>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click']);
    }

    public function content(): Content
    {
        $items = app(GrowthMap::class)->items();
        $track = fn (?array $item) => $item === null ? null : $item['url'].'?'.http_build_query(['utm_source' => 'newsletter', 'utm_medium' => 'email', 'utm_campaign' => 'weekly-'.$this->package->id]);

        return new Content(markdown: 'emails.weekly-impact', with: [
            'package' => $this->package, 'toolUrl' => $track($items[$this->package->item] ?? null) ?? route('home'),
            'reading' => $items[$this->package->reading] ?? null, 'readingUrl' => $track($items[$this->package->reading] ?? null),
            'manageUrl' => route('weekly.manage', $this->token), 'unsubscribeUrl' => route('newsletter.unsubscribe', $this->token),
        ]);
    }
}

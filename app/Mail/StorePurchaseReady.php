<?php

namespace App\Mail;

use App\Domain\Store\Models\StoreOrder;
use App\Support\SiteLocale;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** تأكيد الشراء. Links to the purchases page, never to a file: the files stay behind the buyer's login. */
class StorePurchaseReady extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public StoreOrder $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('حزمتك جاهزة للتنزيل: :title', ['title' => $this->order->product_title], $this->order->locale));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.store-purchase-ready', with: [
            'name' => $this->order->user?->name,
            'title' => $this->order->product_title,
            'paid' => $this->order->amount > 0,
            'amount' => StoreOrder::money($this->order->amount, $this->order->currency),
            'reference' => $this->order->public_id,
            'url' => SiteLocale::url($this->order->locale ?? 'ar', '/app/purchases'),
        ]);
    }
}

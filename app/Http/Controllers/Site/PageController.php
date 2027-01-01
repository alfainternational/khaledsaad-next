<?php

namespace App\Http\Controllers\Site;

use App\Domain\Commerce\Services\CreditLedger;
use App\Domain\Store\Models\StoreProduct;
use App\Domain\Store\Services\StoreFunnel;
use App\Domain\Support\Models\ContactMessage;
use App\Http\Controllers\Controller;
use App\Mail\ContactMessage as ContactMessageMail;
use App\Support\FreeMode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PageController extends Controller
{
    public function pricing()
    {
        $plan = DB::table('plans')->where('slug', 'pro')->where('is_active', true)->first();

        return FreeMode::on() ? view('site.pricing-free', ['credits' => CreditLedger::freeMonthlyCredits()]) : view('site.pricing', ['plan' => $plan]);
    }

    /** نموذج التواصل؛ ‎?product=‎ يملأ طلب منتج منشور ما دام الدفع المباشر غير مفعّل. */
    public function contactForm(Request $request): View
    {
        $slug = $request->query('product');
        $product = is_string($slug) ? StoreProduct::published()->where('slug', $slug)->first() : null;

        return view('site.contact', ['product' => $product]);
    }

    /**
     * /contact (blueprint §4.13): validate, record in the database, then queue the formatted mail to support.
     * The honeypot field keeps bots out without an external CAPTCHA; those submissions are stored as spam and never mailed.
     */
    public function contact(Request $request, StoreFunnel $funnel)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'], 'email' => ['required', 'email', 'max:254'],
            'message' => ['required', 'string', 'min:10', 'max:5000'], 'website' => ['nullable', 'string', 'max:255'],
            'product' => ['nullable', 'string', 'max:120'],
        ]);
        // The same person sending the same text again adds nothing; bots post each message several times.
        $isSpam = ! empty($data['website'])
            || ContactMessage::query()->where('status', '!=', 'spam')->where('email', Str::lower($data['email']))->where('message', $data['message'])->where('created_at', '>', now()->subDay())->exists();
        ContactMessage::query()->create([
            'user_id' => $request->user()?->id, 'name' => $data['name'], 'email' => Str::lower($data['email']), 'message' => $data['message'],
            'status' => $isSpam ? 'spam' : 'new',
            'ip_hash' => $request->ip() ? hash('sha256', (string) $request->ip().config('app.key')) : null,
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'request_id' => $request->attributes->get('request_id'),
        ]);
        $product = empty($data['product']) ? null : StoreProduct::published()->where('slug', $data['product'])->first();
        if (! $isSpam) {
            Mail::to(config('platform.support_email'))->queue(new ContactMessageMail($data['name'], $data['email'], $data['message']));
            if ($product) {
                $funnel->track($request, 'store.requested', $product);
            }
        }

        return redirect()->route('contact')->with('status', $product
            ? __('استلمنا طلبك «:title» وسنرد على بريدك الإلكتروني. لم تدفع شيئًا.', ['title' => $product->text('title')])
            : __('استلمنا رسالتك وسنرد على بريدك الإلكتروني.'));
    }
}

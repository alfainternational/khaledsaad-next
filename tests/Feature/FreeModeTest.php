<?php

namespace Tests\Feature;

use App\Domain\Academy\Services\CertificateIssuer;
use App\Domain\Commerce\Services\CreditLedger;
use App\Domain\Commerce\Services\PayPalClient;
use App\Domain\Store\Models\StoreOrder;
use App\Domain\Store\Models\StoreProduct;
use App\Domain\Store\Models\StoreProductFile;
use App\Domain\Workspace\Models\Workspace;
use App\Mail\StorePurchaseReady;
use App\Models\User;
use App\Support\FreeMode;
use App\Support\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/** PLATFORM_FREE=true: nothing shows a price, nothing reaches PayPal, and packs and services are still delivered. */
class FreeModeTest extends TestCase
{
    use RefreshDatabase;

    /** Wording about our own prices only: samples and questions may mention the customer's prices and fees. */
    private const PAID_WORDS = '/PayPal|\bUSD\b|دولار|خصم 50|50%|نصف السعر|(?<!\p{L})ادفع(?!\p{L})|اشترِ|خدمة مدفوعة|حزمة مدفوعة|الخطط والأسعار|ثم تدفع|قبل أن تدفع(?!\p{L})|half price|half the price|then pay|before you pay|see the price|Prices are set|Refund policy|Refunds|your country.s currency/iu';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(StoreProductFile::DISK);
        Mail::fake();
        Http::preventStrayRequests();
        config()->set('platform.free', true);
        config()->set('services.paypal', ['client_id' => 'id', 'secret' => 'secret', 'mode' => 'live', 'webhook_id' => 'WH', 'base_url' => 'https://paypal.test']);
    }

    private function publishCatalog(): void
    {
        foreach (['pricing-profit-kit', 'freelancer-client-kit'] as $slug) {
            Storage::disk(StoreProductFile::DISK)->put("store-packs/{$slug}/fixture.txt", 'test fixture');
        }
        $this->artisan('platform:store-sync', ['--publish' => true]);
        StoreProduct::query()->update(['status' => 'published']);
    }

    private function product(array $attributes = []): StoreProduct
    {
        return StoreProduct::query()->create($attributes + [
            'slug' => 'svc', 'type' => 'service', 'title' => 'خدمة اختبار', 'summary' => 'ملخص', 'description' => 'وصف', 'price' => 3900,
            'currency' => 'USD', 'status' => 'published', 'delivery_days' => 5, 'max_open' => 1, 'questions' => ['سؤال أول'],
        ]);
    }

    /** What a visitor or a search engine reads: no scripts except JSON-LD, no style, no tags. */
    private function readable(string $html): string
    {
        $html = str_replace('"price":"0.00","priceCurrency":"USD"', '', $html);
        $html = preg_replace(['/<style.*?<\/style>/su', '/<script(?![^>]*ld\+json).*?<\/script>/su'], ' ', $html);

        return preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('/<meta[^>]*content="([^"]*)"[^>]*>/u', ' $1 ', $html))));
    }

    public function test_no_page_shows_a_price_or_a_payment_step(): void
    {
        $this->seed();
        $this->publishCatalog();
        $slugs = StoreProduct::query()->pluck('slug');
        $this->assertCount(6, $slugs);
        $user = User::factory()->create();
        $workspace = Workspace::query()->create(['name' => 'م', 'slug' => 'm']);
        $workspace->members()->attach($user, ['role' => 'owner']);

        $public = collect(['/', '/pricing', '/store', '/contact', '/about', '/terms', '/privacy', '/llms.txt', '/tools', '/articles'])
            ->merge($slugs->map(fn ($s) => "/store/$s"))->merge($slugs->map(fn ($s) => "/contact?service=$s"));
        $english = collect(['/en', '/en/store', '/en/about', '/en/terms', '/en/privacy', '/en/contact'])
            ->merge($slugs->map(fn ($s) => "/en/store/$s"))->merge($slugs->map(fn ($s) => "/en/contact?service=$s"));
        $member = collect(['/app/purchases', '/en/app/purchases', '/app/billing', '/app/progress', '/dashboard'])
            ->merge($slugs->map(fn ($s) => "/app/store/$s/checkout"))->merge($slugs->map(fn ($s) => "/en/app/store/$s/checkout"));

        $found = [];
        $read = 0;
        foreach ([[$public->merge($english), null], [$member, $user]] as [$paths, $as]) {
            $as && $this->actingAs($as);
            foreach ($paths as $path) {
                // A full address: an English request leaves /en in the URL generator, which would prefix the next relative one.
                $response = $this->get('http://localhost'.$path);
                if (in_array($response->status(), [301, 302, 404], true)) {
                    $found[] = "$path => {$response->status()}";

                    continue;
                }
                $response->assertOk();
                $read++;
                if (preg_match_all('/.{0,50}(?:'.trim(self::PAID_WORDS, '/iu').').{0,50}/iu', $this->readable($response->getContent()), $m)) {
                    $found[] = "$path => ".implode(' || ', array_unique($m[0]));
                }
            }
        }
        $this->assertSame([], $found);
        $this->assertGreaterThan(50, $read);
    }

    public function test_a_service_is_ordered_for_free_once_and_keeps_its_capacity_limit(): void
    {
        $product = $this->product();
        $buyer = User::factory()->create();
        $url = '/app/store/svc/checkout';
        $this->get('/store/svc')->assertOk()->assertSee('أجب عن الأسئلة واطلب مجانًا')->assertSee('https://schema.org/InStock', false);
        $this->actingAs($buyer)->post($url, ['answers' => ['']])->assertSessionHasErrors();
        $this->travelTo('2027-01-04 10:00:00'); // Monday
        $this->post($url, ['answers' => ['سر تجاري']])->assertRedirect('/app/purchases');
        $this->post($url, ['answers' => ['سر تجاري']]);

        $order = StoreOrder::query()->sole();
        $this->assertSame(['paid', 0, false], [$order->status, $order->amount, $order->is_test]);
        $this->assertSame('2027-01-11', $order->due_at->toDateString());
        $this->assertSame(3900, $product->refresh()->price);
        $this->actingAs(User::factory()->create())->post($url, ['answers' => ['جواب']]);
        $this->assertSame(1, StoreOrder::query()->count());
        Http::assertNothingSent();

        $admin = User::factory()->create();
        $admin->forceFill(['platform_role' => 'admin'])->save();
        $this->actingAs($admin)->get('/admin/store')->assertOk()->assertSee('الموقع مجاني الآن')->assertSee('<b>1</b><span>طلبات مجانية', false)->assertSee('<b>0</b><span>مبيعات مدفوعة', false);
    }

    public function test_a_pack_is_added_to_the_account_and_downloads(): void
    {
        $pack = $this->product(['slug' => 'pack', 'type' => 'pack', 'questions' => null, 'max_open' => null, 'delivery_days' => null]);
        Storage::disk(StoreProductFile::DISK)->put('store/a.pdf', 'PDF-BYTES');
        $file = $pack->files()->create(['name' => 'a.pdf', 'path' => 'store/a.pdf', 'mime' => 'application/pdf', 'bytes' => 9]);

        $this->post('/app/store/pack/checkout')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->post('/app/store/pack/checkout')->assertRedirect('/app/purchases');
        $order = StoreOrder::query()->sole();
        Mail::assertQueued(StorePurchaseReady::class, fn ($mail) => ! preg_match('/الدفع|المبلغ|دولار/u', $mail->render()));
        $this->get('/app/purchases')->assertOk()->assertSee('a.pdf');
        $this->get(route('app.purchases.download', [$order, $file]))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('app.purchases.download', [$order, $file]))->assertNotFound();
    }

    public function test_no_new_payment_can_start_and_a_payment_in_progress_is_not_captured(): void
    {
        $product = $this->product();
        $buyer = User::factory()->create();
        $order = StoreOrder::query()->create(['public_id' => fake()->uuid(), 'user_id' => $buyer->id, 'store_product_id' => $product->id, 'product_title' => 'x',
            'type' => 'service', 'amount' => 3900, 'currency' => 'USD', 'status' => 'pending', 'provider_checkout_id' => 'PP-1']);
        $this->actingAs($buyer)->get('/app/store/paypal/return?token=PP-1')->assertRedirect('/app/store/svc/checkout');
        $this->assertSame('pending', $order->refresh()->status);
        Http::assertNothingSent();

        $this->assertTrue(app(PayPalClient::class)->isConfigured());
        $this->assertFalse(app(PayPalClient::class)->acceptsPayments());
        $this->expectException(RuntimeException::class);
        app(PayPalClient::class)->captureOrder('PP-1');
    }

    public function test_professional_benefits_are_free_and_the_monthly_credits_are_added_once(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::query()->create(['name' => 'م', 'slug' => 'm']);
        $workspace->members()->attach($user, ['role' => 'owner']);
        $ledger = app(CreditLedger::class);
        $this->assertSame($ledger->balance($workspace), $ledger->balance($workspace));
        $this->assertSame(CreditLedger::freeMonthlyCredits(), $ledger->balance($workspace));
        $this->assertGreaterThan(0, CreditLedger::freeMonthlyCredits());
        $this->assertSame(1, DB::table('credit_entries')->count());
        $this->assertTrue(app(CertificateIssuer::class)->hasPaidPlan($user));
    }

    public function test_switching_it_off_restores_prices_the_offer_and_payment(): void
    {
        $product = $this->product();
        $this->assertSame(0, $product->amountDue());
        $this->assertFalse(Sale::active());

        config()->set('platform.free', false);
        $this->assertSame(3900, $product->amountDue());
        $this->assertTrue(app(PayPalClient::class)->acceptsPayments());
        $this->get('/store/svc')->assertOk()->assertSee('39 دولار');
        $this->get('/pricing')->assertOk()->assertSee('الخطة الاحترافية')->assertViewIs('site.pricing');
    }

    public function test_only_an_account_past_its_free_orders_sees_prices_and_pays(): void
    {
        $product = $this->product(['max_open' => null]);
        [$heavy, $other] = User::factory()->count(2)->create();
        $order = fn (User $user, array $extra = []) => StoreOrder::query()->create($extra + ['public_id' => fake()->uuid(), 'user_id' => $user->id, 'store_product_id' => $product->id,
            'product_title' => 'x', 'type' => 'service', 'amount' => 0, 'currency' => 'USD', 'status' => 'paid', 'paid_at' => now(), 'brief_at' => now(), 'delivered_at' => now()]);
        foreach (range(1, 10) as $i) {
            $order($heavy);
        }
        $this->actingAs($heavy)->get('/store/svc')->assertOk()->assertSee('مجاني')->assertDontSee('39 دولار');
        $this->post('/app/store/svc/checkout', ['answers' => ['جواب']])->assertRedirect('/app/purchases');
        $this->assertSame(11, FreeMode::ordersUsed($heavy));
        StoreOrder::query()->update(['delivered_at' => now()]);

        Http::fake(['*/v1/oauth2/token' => Http::response(['access_token' => 't']), '*/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
            '*/v2/checkout/orders' => Http::response(['id' => 'PP-12', 'links' => [['rel' => 'payer-action', 'href' => 'https://www.paypal.com/x']]]),
            '*/capture' => fn () => Http::response(['id' => 'PP-12', 'status' => 'COMPLETED', 'purchase_units' => [['payments' => ['captures' => [['id' => 'CAP', 'status' => 'COMPLETED',
                'amount' => ['value' => '39.00', 'currency_code' => 'USD'], 'custom_id' => StoreOrder::query()->where('provider_checkout_id', 'PP-12')->value('public_id')]]]]]])]);
        $this->get('/store/svc')->assertOk()->assertSee('39 دولار')->assertSee('أجب عن الأسئلة ثم ادفع');
        $this->get('/app/store/svc/checkout')->assertOk()->assertSee('استخدمت طلباتك المجانية')->assertSee('39 دولار');
        $this->get('/terms')->assertSee('PayPal');
        $this->post('/app/store/svc/checkout', ['answers' => ['جواب']])->assertRedirect('https://www.paypal.com/x');

        $this->actingAs($other)->get('/store/svc')->assertOk()->assertSee('مجاني')->assertDontSee('39 دولار');
        $pending = $order($other, ['status' => 'pending', 'amount' => 3900, 'paid_at' => null, 'provider_checkout_id' => 'PP-OTHER']);
        foreach (['PP-OTHER', 'PP-12'] as $id) {
            $this->postJson('/webhooks/paypal', ['id' => 'E-'.$id, 'event_type' => 'CHECKOUT.ORDER.APPROVED', 'resource' => ['id' => $id]], [
                'paypal-auth-algo' => 'a', 'paypal-cert-url' => 'c', 'paypal-transmission-id' => 'i', 'paypal-transmission-sig' => 's', 'paypal-transmission-time' => 't',
            ])->assertOk();
        }
        $this->assertSame('pending', $pending->refresh()->status);
        $this->assertSame('paid', StoreOrder::query()->where('provider_checkout_id', 'PP-12')->value('status'));
    }
}

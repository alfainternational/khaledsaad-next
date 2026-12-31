<?php

namespace Tests\Feature;

use App\Domain\Insights\Models\LearnerEvent;
use App\Domain\Store\Models\StoreOrder;
use App\Domain\Store\Models\StoreProduct;
use App\Domain\Store\Services\StoreFunnel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreFunnelTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = ['User-Agent' => 'Mozilla/5.0 Chrome/140'];

    private function product(): StoreProduct
    {
        $item = collect(require database_path('store-catalog.php'))->firstWhere('slug', 'sales-page-review');

        return StoreProduct::query()->create(['price' => 3900] + $item + ['currency' => 'USD', 'status' => 'published', 'published_at' => now()]);
    }

    private function order(StoreProduct $product, array $attrs = []): StoreOrder
    {
        return StoreOrder::query()->create($attrs + ['public_id' => (string) Str::uuid(), 'user_id' => User::factory()->create()->id, 'store_product_id' => $product->id,
            'product_title' => 'x', 'amount' => 3900, 'currency' => 'USD', 'status' => 'paid', 'type' => 'service', 'paid_at' => now(), 'source' => 'youtube']);
    }

    public function test_views_and_requests_are_counted_once_per_visitor_with_their_source(): void
    {
        Mail::fake();
        $product = $this->product();
        $this->withCookie(config('session.cookie'), Str::random(40)); // tests do not carry the session cookie over by themselves
        $this->withHeaders(self::BROWSER)->get('/?utm_source=YouTube')->assertOk();
        $this->get('/store/'.$product->slug)->assertOk();
        $this->get('/store/'.$product->slug)->assertOk();
        $this->get('/contact?product='.$product->slug)->assertSee('name="product" value="sales-page-review"', false);
        $this->post('/contact', ['name' => 'أحمد', 'email' => 'a@example.com', 'message' => 'أريد هذه الخدمة لمتجري', 'product' => $product->slug])->assertRedirect()->assertSessionHas('status', fn ($s) => str_contains($s, 'لم تدفع شيئًا'));

        $report = app(StoreFunnel::class)->report();
        $this->assertSame([1, 1, 0, 0], array_slice(array_values($report['products'][$product->slug]), 0, 4));
        $this->assertSame(1, $report['sources']['youtube']['viewers']);
        $this->assertSame(1, $report['sources']['youtube']['requests']);
    }

    public function test_referrer_names_are_cleaned_and_own_pages_do_not_replace_the_source(): void
    {
        $product = $this->product();
        $this->get('/store/'.$product->slug, self::BROWSER + ['Referer' => 'https://l.facebook.com/x?y=1'])->assertOk();
        $this->get('/store/'.$product->slug, self::BROWSER + ['Referer' => 'http://localhost/store'])->assertOk();
        $this->assertSame(['facebook.com', 'facebook.com'], LearnerEvent::query()->where('event', 'store.viewed')->get()->pluck('meta.source')->all());
        $this->get('/store?utm_source[]=x', self::BROWSER)->assertOk();
    }

    public function test_robots_staff_and_browser_made_events_are_not_counted(): void
    {
        $product = $this->product();
        $this->get('/store/'.$product->slug, ['User-Agent' => 'Googlebot/2.1'])->assertOk();
        $this->withHeaders(self::BROWSER)->postJson('/events', ['event' => 'store.viewed', 'meta' => ['product' => $product->slug]])->assertStatus(422);
        $admin = User::factory()->create();
        $admin->forceFill(['platform_role' => 'admin'])->save();
        $this->actingAs($admin)->get('/store/'.$product->slug)->assertOk();
        $this->assertSame(0, LearnerEvent::query()->where('event', 'store.viewed')->count());
    }

    public function test_money_excludes_test_orders_and_full_refunds(): void
    {
        $product = $this->product();
        $this->order($product, ['delivered_at' => now()]);
        $this->order($product, ['status' => 'refunded']);
        $this->order($product, ['is_test' => true]);
        $this->order($product, ['status' => 'pending', 'paid_at' => null]);
        $row = app(StoreFunnel::class)->report()['products'][$product->slug];
        $this->assertSame([2, 1, 1, 3900], [$row['paid'], $row['delivered'], $row['refunded'], $row['net']]);
        $this->assertSame(3900, app(StoreFunnel::class)->report()['sources']['youtube']['net']);

        $admin = User::factory()->create();
        $admin->forceFill(['platform_role' => 'admin'])->save();
        $this->actingAs($admin)->get('/admin/store')->assertOk()->assertSee('من المشاهدة إلى المال')->assertSee('39.00')->assertDontSee('78.00')->assertSee('(اختبار)');
    }

    public function test_sandbox_checkout_is_marked_as_test_and_keeps_its_source(): void
    {
        config(['services.paypal' => ['client_id' => 'id', 'secret' => 's', 'webhook_id' => 'w', 'mode' => 'sandbox', 'base_url' => '']]);
        Http::fake(['*/v1/oauth2/token' => Http::response(['access_token' => 't']), '*/v2/checkout/orders' => Http::response(['id' => 'PP-1', 'links' => [['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/x']]])]);
        $product = $this->product();
        $this->actingAs(User::factory()->create())->withHeaders(self::BROWSER)->get('/store?utm_source=linkedin');
        $this->post('/app/store/'.$product->slug.'/checkout', ['answers' => array_fill(0, 5, 'جواب')])->assertRedirect('https://www.sandbox.paypal.com/x');
        $order = StoreOrder::query()->sole();
        $this->assertTrue($order->is_test);
        $this->assertSame('linkedin', $order->source);
        $this->assertSame(1, app(StoreFunnel::class)->report()['products'][$product->slug]['checkouts']);
    }

    public function test_the_same_message_sent_again_is_kept_but_mailed_once(): void
    {
        Mail::fake();
        foreach (range(1, 2) as $ignored) {
            $this->post('/contact', ['name' => 'زائر', 'email' => 'same@example.com', 'message' => 'أريد السؤال عن الحزمة.'])->assertRedirect();
        }
        Mail::assertQueuedCount(1);
        $this->assertDatabaseCount('contact_messages', 2);
    }
}

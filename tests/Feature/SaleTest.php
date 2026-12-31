<?php

namespace Tests\Feature;

use App\Domain\Store\Models\StoreOrder;
use App\Domain\Store\Models\StoreProduct;
use App\Domain\Workspace\Models\Workspace;
use App\Models\User;
use App\Support\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use RefreshDatabase;

    private int $paypalId = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['platform.sale' => ['starts_at' => '2026-12-31T12:00:00+03:00', 'hours' => 72, 'percent' => 50],
            'services.paypal' => ['client_id' => 'id', 'secret' => 's', 'webhook_id' => 'w', 'mode' => 'sandbox', 'base_url' => '']]);
        Http::fake(['*/v1/oauth2/token' => Http::response(['access_token' => 't']), '*/v2/checkout/orders' => fn () => Http::response(['id' => 'PP-'.++$this->paypalId, 'links' => [['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/x']]])]);
    }

    private function product(): StoreProduct
    {
        $item = collect(require database_path('store-catalog.php'))->firstWhere('slug', 'sales-page-review');

        return StoreProduct::query()->updateOrCreate(['slug' => $item['slug']], $item + ['currency' => 'USD', 'status' => 'published', 'published_at' => now()]);
    }

    public function test_the_sale_runs_for_exactly_72_hours(): void
    {
        foreach (['2026-12-31T11:59:59+03:00' => 900, '2026-12-31T12:00:00+03:00' => 450, '2027-01-03T11:59:59+03:00' => 450, '2027-01-03T12:00:00+03:00' => 900] as $at => $price) {
            Carbon::setTestNow($at);
            $this->assertSame($price, Sale::price(900), $at);
        }
        config(['platform.sale.starts_at' => '']);
        $this->assertFalse(Sale::active());
    }

    public function test_pages_show_the_old_price_the_sale_price_and_the_real_end(): void
    {
        $product = $this->product();
        Carbon::setTestNow('2027-01-01T10:00:00+03:00');
        $this->get('/')->assertOk()->assertSee('خصم 50% على كل الأسعار')->assertSee('data-sale-ends="2027-01-03T', false)->assertSee('4.50 دولار');
        $this->get('/store/'.$product->slug)->assertOk()->assertSee('4.50 دولار')->assertSee('9 دولارات')->assertSee('"price":"4.50"', false)->assertSee('"priceValidUntil":"2027-01-03"', false)->assertSee('الأحد 3 يناير');
        $this->get('/pricing')->assertOk()->assertSee('1.50');
        $this->get('/en/store/'.$product->slug)->assertOk()->assertSee('$4.50')->assertSee('50% off');

        Carbon::setTestNow('2027-01-03T12:00:00+03:00');
        $this->get('/')->assertOk()->assertDontSee('data-sale-ends', false)->assertDontSee('4.50 دولار');
        $this->get('/store/'.$product->slug)->assertOk()->assertDontSee('price-before', false)->assertSee('"price":"9.00"', false);
    }

    public function test_paypal_is_asked_for_the_price_on_the_page(): void
    {
        $product = $this->product();
        $user = User::factory()->create();
        Carbon::setTestNow('2027-01-01T10:00:00+03:00');
        $this->actingAs($user)->get('/app/store/'.$product->slug.'/checkout')->assertOk()->assertSee('4.50 دولار');
        $this->post('/app/store/'.$product->slug.'/checkout', ['answers' => array_fill(0, 5, 'جواب')])->assertRedirect('https://www.sandbox.paypal.com/x');
        $this->assertSame(450, (int) StoreOrder::query()->sole()->amount);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v2/checkout/orders') && data_get($request->data(), 'purchase_units.0.amount.value') === '4.50');

        // بعد النهاية يُنشأ طلب جديد بالسعر المعتاد ولا يُعاد استخدام طلب العرض.
        Carbon::setTestNow('2027-01-03T12:00:01+03:00');
        $this->post('/app/store/'.$product->slug.'/checkout', ['answers' => array_fill(0, 5, 'جواب')])->assertRedirect();
        $this->assertSame([450, 900], StoreOrder::query()->orderBy('id')->pluck('amount')->map(fn ($a) => (int) $a)->all());
    }

    public function test_the_plan_is_charged_at_the_sale_price(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::query()->create(['name' => 'w', 'slug' => 'w-sale']);
        $workspace->members()->attach($user, ['role' => 'owner']);
        Carbon::setTestNow('2027-01-01T10:00:00+03:00');
        $plan = DB::table('plans')->where('is_active', true)->where('price', '>', 0)->first();
        $this->actingAs($user)->post('/app/billing/orders', ['workspace_id' => $workspace->id, 'plan_id' => $plan->id])->assertRedirect();
        $this->assertSame(150, (int) DB::table('orders')->value('amount'));
    }
}

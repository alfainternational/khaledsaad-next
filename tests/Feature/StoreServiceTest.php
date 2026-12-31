<?php

namespace Tests\Feature;

use App\Domain\Store\Models\StoreOrder;
use App\Domain\Store\Models\StoreProduct;
use App\Domain\Store\Models\StoreProductFile;
use App\Domain\Store\Services\SettleStoreOrder;
use App\Mail\StorePurchaseReady;
use App\Mail\StoreServiceNotice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(StoreProductFile::DISK);
        Mail::fake();
        Http::preventStrayRequests();
        config()->set('services.paypal', ['client_id' => 'id', 'secret' => 'secret', 'mode' => 'sandbox', 'webhook_id' => 'WH', 'base_url' => 'https://paypal.test']);
    }

    private function service(array $attributes = []): StoreProduct
    {
        return StoreProduct::query()->create($attributes + [
            'slug' => 'svc', 'type' => 'service', 'title' => 'خدمة اختبار', 'summary' => 'ملخص', 'description' => 'وصف', 'price' => 3900,
            'currency' => 'USD', 'status' => 'published', 'delivery_days' => 5, 'max_open' => 1, 'questions' => ['سؤال أول', 'سؤال ثان'],
        ]);
    }

    private function order(StoreProduct $product, User $user, array $attributes = []): StoreOrder
    {
        return StoreOrder::query()->create($attributes + [
            'public_id' => fake()->uuid(), 'user_id' => $user->id, 'store_product_id' => $product->id, 'product_title' => $product->title, 'type' => 'service',
            'delivery_days' => 5, 'amount' => 3900, 'currency' => 'USD', 'status' => 'paid', 'provider_checkout_id' => fake()->uuid(), 'paid_at' => now(),
        ]);
    }

    public function test_the_buyer_sees_the_questions_and_an_example_then_answers_before_paying(): void
    {
        $product = $this->service(['slug' => 'pricing-review']);
        $this->get('/store/pricing-review')->assertOk()->assertSee('شاهد ما ستستلمه قبل أن تدفع')->assertSee('علبة هدايا')->assertSee('سؤال أول')->assertSee('سؤال ثان')->assertSee('أجب عن الأسئلة ثم ادفع');

        Http::fake(['*/v1/oauth2/token' => Http::response(['access_token' => 't']), '*/v2/checkout/orders' => Http::response(['id' => 'PP-7', 'links' => [['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/x']]])]);
        $buyer = User::factory()->create();
        $this->actingAs($buyer)->get('/app/store/pricing-review/checkout')->assertOk()->assertSee('سؤال أول')->assertSee('احفظ الإجابات وتابع إلى PayPal');
        $this->post('/app/store/pricing-review/checkout', ['answers' => ['جواب واحد']])->assertSessionHasErrors();
        $this->assertSame(0, StoreOrder::query()->count());
        Http::assertNothingSent();

        $this->travelTo('2027-01-04 10:00:00'); // Monday
        $this->post('/app/store/pricing-review/checkout', ['answers' => ['سر تجاري', 'جواب ثان']])->assertRedirect('https://www.sandbox.paypal.com/x');
        $order = StoreOrder::query()->sole();
        $this->assertNull($order->brief_at);
        $this->get('/app/store/pricing-review/checkout')->assertOk()->assertSee('سر تجاري');
        $this->actingAs(User::factory()->create())->get('/app/store/pricing-review/checkout')->assertOk()->assertDontSee('سر تجاري');

        app(SettleStoreOrder::class)->paid($order->public_id, 'PP-7', ['id' => 'CAP', 'amount_minor' => 3900, 'currency' => 'USD'], [], 'test');
        $order->refresh();
        $this->assertSame('2027-01-11', $order->due_at->toDateString());
        $this->assertSame('سر تجاري', $order->brief[0]['a']);
        Mail::assertQueued(StoreServiceNotice::class, fn ($m) => $m->hasTo($buyer->email));
        Mail::assertQueued(StoreServiceNotice::class, fn ($m) => $m->hasTo(config('platform.support_email')));
        $this->actingAs($buyer)->get('/app/purchases')->assertOk()->assertSee('قيد التنفيذ')->assertDontSee('أرسل الإجابات');
    }

    public function test_the_example_is_shown_in_english(): void
    {
        $this->service(['slug' => 'pricing-review']);
        $this->get('/en/store/pricing-review')->assertOk()->assertSee('See what you will receive before you pay')->assertSee('Gift box');
    }

    public function test_every_product_shows_an_example_in_both_languages(): void
    {
        foreach (require database_path('store-catalog.php') as $item) {
            foreach ($item['slug'] === 'pricing-profit-kit' ? [] : ['ar', 'en'] as $locale) {
                $this->assertFileExists(resource_path("store-samples/{$item['slug']}.{$locale}.md"));
            }
        }
    }

    public function test_a_service_goes_from_payment_to_brief_to_delivery(): void
    {
        $product = $this->service();
        $buyer = User::factory()->create();
        $order = $this->order($product, $buyer, ['status' => 'pending', 'provider_checkout_id' => 'PP-9', 'paid_at' => null]);
        app(SettleStoreOrder::class)->paid($order->public_id, 'PP-9', ['id' => 'CAP', 'amount_minor' => 3900, 'currency' => 'USD'], [], 'test');
        Mail::assertQueued(StoreServiceNotice::class, fn ($m) => $m->hasTo($buyer->email));
        Mail::assertNotQueued(StorePurchaseReady::class);

        $this->actingAs($buyer)->get('/app/purchases')->assertOk()->assertSee('سؤال أول')->assertSee('بانتظار إجابات المشتري');
        $this->post("/app/purchases/{$order->public_id}/brief", ['answers' => ['جواب']])->assertSessionHasErrors();
        $this->travelTo('2027-01-04 10:00:00'); // Monday
        $this->post("/app/purchases/{$order->public_id}/brief", ['answers' => ['سر تجاري', 'جواب ثان']])->assertSessionHasNoErrors();
        $order->refresh();
        $this->assertSame('2027-01-11', $order->due_at->toDateString());
        $this->assertSame('سر تجاري', $order->brief[0]['a']);
        $this->assertStringNotContainsString('سر تجاري', (string) DB::table('store_orders')->value('brief'));
        Mail::assertQueued(StoreServiceNotice::class, fn ($m) => $m->hasTo(config('platform.support_email')));
        $this->post("/app/purchases/{$order->public_id}/brief", ['answers' => ['تغيير', 'تغيير']]);
        $this->assertSame('سر تجاري', $order->refresh()->brief[0]['a']);

        $admin = User::factory()->create(['platform_role' => 'admin']);
        $this->actingAs($admin)->get('/admin/store')->assertOk()->assertSee('طلبات خدمات تنتظر التنفيذ');
        $this->get("/admin/store/orders/{$order->public_id}")->assertOk()->assertSee('سر تجاري');
        $this->post("/admin/store/orders/{$order->public_id}/deliver", ['file' => UploadedFile::fake()->createWithContent('تقرير.txt', 'REPORT'), 'note' => 'ملاحظة التسليم'])->assertSessionHasNoErrors();
        $file = $order->deliveries()->firstOrFail();
        $this->assertNotNull($order->refresh()->delivered_at);

        $this->actingAs($buyer)->get('/app/purchases')->assertSee('سُلّم الطلب')->assertSee('ملاحظة التسليم');
        $this->assertSame('REPORT', $this->get("/app/purchases/{$order->public_id}/deliveries/{$file->id}")->assertOk()->streamedContent());
        $this->actingAs(User::factory()->create())->get("/app/purchases/{$order->public_id}/deliveries/{$file->id}")->assertNotFound();
        $order->update(['status' => 'refunded']);
        $this->actingAs($buyer)->get("/app/purchases/{$order->public_id}/deliveries/{$file->id}")->assertNotFound();
    }

    public function test_sales_stop_at_capacity_and_resume_after_delivery(): void
    {
        $product = $this->service();
        $open = $this->order($product, User::factory()->create());
        $this->get('/store/svc')->assertOk()->assertSee('اكتمل عدد الطلبات')->assertDontSee('اطلب الخدمة');
        $this->actingAs(User::factory()->create())->post('/app/store/svc/checkout')->assertRedirect('/store/svc');
        $this->assertSame(1, StoreOrder::query()->count());
        Http::assertNothingSent();

        $open->update(['delivered_at' => now()]);
        $this->get('/app/store/svc/checkout')->assertOk()->assertSee('5 أيام عمل');
        // A delivered service can be bought again by the same person; an open one cannot.
        $this->actingAs($open->user)->get('/app/store/svc/checkout')->assertOk();
        $open->update(['delivered_at' => null]);
        $this->get('/app/store/svc/checkout')->assertRedirect('/app/purchases');
    }

    public function test_only_the_buyer_briefs_and_only_store_roles_deliver(): void
    {
        $order = $this->order($this->service(), User::factory()->create());
        $this->actingAs(User::factory()->create())->post("/app/purchases/{$order->public_id}/brief", ['answers' => ['أ', 'ب']])->assertNotFound();
        $this->get("/admin/store/orders/{$order->public_id}")->assertForbidden();
        $this->actingAs(User::factory()->create(['platform_role' => 'editor']))->get("/admin/store/orders/{$order->public_id}")->assertForbidden();
        $this->actingAs(User::factory()->create(['platform_role' => 'admin']))
            ->post("/admin/store/orders/{$order->public_id}/deliver", ['file' => UploadedFile::fake()->createWithContent('a.txt', 'x')])->assertSessionHasErrors('file');
        $this->assertNull($order->refresh()->delivered_at);
    }

    public function test_account_deletion_keeps_the_sale_and_erases_the_brief(): void
    {
        $user = User::factory()->create();
        $order = $this->order($this->service(), $user, ['brief' => [['q' => 'س', 'a' => 'ج']], 'brief_at' => now()]);
        $this->actingAs($user)->delete('/profile', ['password' => 'password']);
        $this->assertModelMissing($user);
        $this->assertNull($order->refresh()->brief);
        $this->assertSame(3900, $order->amount);
    }

    public function test_catalog_sync_creates_once_and_never_overwrites_admin_changes(): void
    {
        $this->artisan('platform:store-sync')->assertFailed(); // the paid files are not in the repository
        $this->assertSame(['service'], StoreProduct::query()->distinct()->pluck('type')->all());
        foreach (['pricing-profit-kit', 'freelancer-client-kit'] as $slug) {
            Storage::disk(StoreProductFile::DISK)->put("store-packs/{$slug}/ملف.txt", 'x');
        }
        StoreProduct::query()->where('slug', 'pricing-review')->update(['price' => 9900]);
        $this->artisan('platform:store-sync', ['--publish' => true])->assertSuccessful();
        $this->artisan('platform:store-sync')->assertSuccessful();
        $this->assertSame(6, StoreProduct::query()->count());
        $this->assertSame(2, StoreProductFile::query()->count());
        $this->assertSame(9900, StoreProduct::query()->where('slug', 'pricing-review')->value('price'));
        $this->assertSame(2, StoreProduct::query()->where('status', 'published')->count());
        $this->get('/store')->assertOk()->assertSee('حزمة المستقل')->assertDontSee('مراجعة صفحة البيع');
        $this->get('/terms')->assertOk()->assertSee('id="store-refunds"', false);
    }
}

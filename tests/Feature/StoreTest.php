<?php

namespace Tests\Feature;

use App\Domain\Store\Models\StoreOrder;
use App\Domain\Store\Models\StoreProduct;
use App\Domain\Store\Models\StoreProductFile;
use App\Mail\StorePurchaseReady;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'https://paypal.test';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(StoreProductFile::DISK);
        Mail::fake();
        Http::preventStrayRequests();
        config()->set('services.paypal', ['client_id' => 'id', 'secret' => 'secret', 'mode' => 'sandbox', 'webhook_id' => 'WH', 'base_url' => self::API]);
    }

    private function product(array $attributes = [], bool $withFile = true): StoreProduct
    {
        $product = StoreProduct::query()->create($attributes + [
            'slug' => 'pack-'.fake()->unique()->numberBetween(1, 99999), 'title' => 'حزمة اختبار', 'summary' => 'ملخص', 'description' => 'وصف <script>alert(1)</script>',
            'includes' => ['بند أول'], 'price' => 1950, 'currency' => 'USD', 'status' => 'published',
        ]);
        if ($withFile) {
            Storage::disk(StoreProductFile::DISK)->put('store/'.$product->id.'/a.pdf', 'PDF-BYTES');
            $product->files()->create(['name' => 'دليل.pdf', 'path' => 'store/'.$product->id.'/a.pdf', 'mime' => 'application/pdf', 'bytes' => 9]);
        }

        return $product;
    }

    private function order(StoreProduct $product, ?User $user, string $status = 'pending', string $paypalId = 'PP-1'): StoreOrder
    {
        return StoreOrder::query()->create([
            'public_id' => fake()->uuid(), 'user_id' => $user?->id, 'store_product_id' => $product->id, 'product_title' => $product->title,
            'amount' => 1950, 'currency' => 'USD', 'status' => $status, 'provider_checkout_id' => $paypalId,
            'provider_capture_id' => $status === 'paid' ? 'CAP-'.$paypalId : null, 'paid_at' => $status === 'paid' ? now() : null,
        ]);
    }

    private function fakePayPal(array $extra = []): void
    {
        Http::fake($extra + [
            self::API.'/v1/oauth2/token' => Http::response(['access_token' => 't']),
            self::API.'/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
        ]);
    }

    private function capture(StoreOrder $order, string $amount = '19.50', string $id = 'CAP-1'): array
    {
        return ['id' => $id, 'status' => 'COMPLETED', 'amount' => ['value' => $amount, 'currency_code' => 'USD'], 'custom_id' => $order->public_id,
            'supplementary_data' => ['related_ids' => ['order_id' => $order->provider_checkout_id]]];
    }

    private function webhook(string $id, string $type, array $resource)
    {
        return $this->postJson('/webhooks/paypal', ['id' => $id, 'event_type' => $type, 'resource' => $resource], [
            'paypal-auth-algo' => 'a', 'paypal-cert-url' => 'c', 'paypal-transmission-id' => 'i', 'paypal-transmission-sig' => 's', 'paypal-transmission-time' => 't',
        ]);
    }

    public function test_only_published_products_are_public_and_the_store_link_follows_them(): void
    {
        $draft = $this->product(['slug' => 'draft-pack', 'title' => 'سرية', 'status' => 'draft']);
        $this->get('/store')->assertOk()->assertDontSee('سرية')->assertSee('noindex', false);
        $this->get('/store/draft-pack')->assertNotFound();
        $this->get('/')->assertDontSee(route('store.index'), false);
        $this->get('/sitemap.xml')->assertDontSee('/store', false);

        $draft->update(['status' => 'published']);
        $this->get('/')->assertSee(route('store.index'), false);
        $this->get('/store')->assertSee('سرية')->assertSee('19.50 دولار')->assertDontSee('noindex', false);
        $this->get('/store/draft-pack')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('store/'.$draft->id.'/a.pdf', false);
        $this->get('/sitemap.xml')->assertSee(route('store.show', $draft), false);
    }

    public function test_buying_requires_an_account_and_configured_payments(): void
    {
        $product = $this->product();
        $this->get(route('app.store.checkout', $product))->assertRedirect(route('login'));

        config()->set('services.paypal.client_id', null);
        $this->get(route('store.show', $product))->assertSee(route('contact', ['product' => $product->slug]));
        $this->actingAs(User::factory()->create())->post(route('app.store.checkout.store', $product))->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('store_orders', 0);
    }

    public function test_without_payments_the_contact_form_takes_a_request_for_published_products_only(): void
    {
        $product = $this->product(['title' => 'مراجعة صفحة']);
        $draft = $this->product(['title' => 'منتج مخفي', 'status' => 'draft']);

        $this->get(route('contact', ['product' => $product->slug]))->assertOk()->assertSee('طلب: مراجعة صفحة')->assertSee('أريد طلب «مراجعة صفحة»');
        $this->get(route('contact', ['product' => $draft->slug]))->assertOk()->assertDontSee('منتج مخفي');
        $this->get('/contact?product[]=x')->assertOk()->assertDontSee('طلب:');
        $this->get(route('contact'))->assertOk()->assertDontSee('أريد طلب');
    }

    public function test_checkout_sends_the_server_side_price_and_reuses_a_fresh_pending_order(): void
    {
        $product = $this->product();
        $user = User::factory()->create();
        $this->fakePayPal([self::API.'/v2/checkout/orders' => Http::response(['id' => 'PP-1', 'links' => [['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/x']]])]);

        $this->actingAs($user)->get(route('app.store.checkout', $product))->assertOk()->assertSee('19.50 دولار');
        $this->post(route('app.store.checkout.store', $product), ['price' => 1])->assertRedirect('https://www.sandbox.paypal.com/x');
        $this->post(route('app.store.checkout.store', $product))->assertRedirect();
        $this->assertDatabaseCount('store_orders', 1);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/v2/checkout/orders') && $r['purchase_units'][0]['amount'] === ['currency_code' => 'USD', 'value' => '19.50']);
    }

    public function test_a_connection_failure_is_reported_without_a_crash(): void
    {
        $product = $this->product();
        $this->fakePayPal([self::API.'/v2/checkout/orders' => Http::failedConnection()]);
        $this->actingAs(User::factory()->create())->post(route('app.store.checkout.store', $product))->assertSessionHasErrors('payment');
    }

    public function test_return_captures_once_and_opens_the_download(): void
    {
        $product = $this->product();
        $user = User::factory()->create();
        $order = $this->order($product, $user);
        $this->fakePayPal([self::API.'/v2/checkout/orders/PP-1/capture' => Http::response(['purchase_units' => [['payments' => ['captures' => [$this->capture($order)]]]]])]);

        $this->actingAs($user)->get('/app/store/paypal/return?token=PP-1')->assertRedirect(route('app.purchases.index'))->assertSessionHas('status');
        $this->get('/app/store/paypal/return?token=PP-1')->assertRedirect();
        $this->webhook('EV-1', 'PAYMENT.CAPTURE.COMPLETED', $this->capture($order))->assertOk();

        $this->assertSame('paid', $order->fresh()->status);
        Mail::assertQueued(StorePurchaseReady::class, 1);
        $this->assertDatabaseCount('subscriptions', 0);
        $this->assertDatabaseCount('payments', 0);

        $this->get('/app/purchases')->assertSee('دليل.pdf');
        $download = $this->get(route('app.purchases.download', [$order, $product->files->first()]))->assertOk();
        $this->assertSame('PDF-BYTES', $download->streamedContent());
        $this->assertStringContainsString('attachment', $download->headers->get('Content-Disposition'));
        $this->assertSame(1, $order->fresh()->downloads_count);
        $this->get(route('app.store.checkout', $product))->assertRedirect(route('app.purchases.index'));
    }

    public function test_a_wrong_amount_never_opens_the_download(): void
    {
        $product = $this->product();
        $user = User::factory()->create();
        $order = $this->order($product, $user);
        $this->fakePayPal([self::API.'/v2/checkout/orders/PP-1/capture' => Http::response(['purchase_units' => [['payments' => ['captures' => [$this->capture($order, '1.00')]]]]])]);
        $this->actingAs($user)->get('/app/store/paypal/return?token=PP-1')->assertSessionHasErrors('payment');
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_downloads_and_returns_are_private_to_the_buyer(): void
    {
        $product = $this->product();
        $other = $this->product();
        $buyer = User::factory()->create();
        $paid = $this->order($product, $buyer, 'paid');
        $pending = $this->order($product, $buyer, 'pending', 'PP-2');
        $file = $product->files->first();

        $this->get(route('app.purchases.download', [$paid, $file]))->assertRedirect(route('login'));
        $this->actingAs($buyer);
        $this->get(route('app.purchases.download', [$pending, $file]))->assertNotFound();
        $this->get(route('app.purchases.download', [$paid, $other->files->first()]))->assertNotFound();
        $product->update(['status' => 'archived']);
        $this->get(route('app.purchases.download', [$paid, $file]))->assertOk();

        $this->actingAs(User::factory()->create());
        $this->get(route('app.purchases.download', [$paid, $file]))->assertNotFound();
        $this->get('/app/store/paypal/return?token=PP-2')->assertNotFound();
        $this->get('/app/store/paypal/cancel?token=PP-2')->assertNotFound();
        $this->get('/app/store/paypal/return?token[]=PP-2')->assertNotFound();
    }

    public function test_cancel_marks_only_pending_orders_and_a_later_real_payment_still_delivers(): void
    {
        $product = $this->product();
        $user = User::factory()->create();
        $order = $this->order($product, $user);
        $this->fakePayPal();
        $this->actingAs($user)->get('/app/store/paypal/cancel?token=PP-1')->assertRedirect(route('store.show', $product));
        $this->assertSame('cancelled', $order->fresh()->status);

        $this->webhook('EV-2', 'PAYMENT.CAPTURE.COMPLETED', $this->capture($order))->assertOk();
        $this->assertSame('paid', $order->fresh()->status);
        $this->get('/app/store/paypal/cancel?token=PP-1');
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_webhook_captures_an_approved_order_when_the_buyer_never_returns(): void
    {
        $order = $this->order($this->product(), User::factory()->create());
        $this->fakePayPal([self::API.'/v2/checkout/orders/PP-1/capture' => Http::response(['purchase_units' => [['payments' => ['captures' => [$this->capture($order)]]]]])]);
        $this->webhook('EV-3', 'CHECKOUT.ORDER.APPROVED', ['id' => 'PP-1'])->assertOk();
        $this->assertSame('paid', $order->fresh()->status);
        Mail::assertQueued(StorePurchaseReady::class, 1);
    }

    public function test_full_refund_withdraws_access_and_partial_refund_keeps_it(): void
    {
        $product = $this->product();
        $buyer = User::factory()->create();
        $order = $this->order($product, $buyer, 'paid');
        $this->fakePayPal();
        $refund = fn (string $value) => ['id' => 'R', 'amount' => ['value' => $value, 'currency_code' => 'USD'], 'links' => [['rel' => 'up', 'href' => 'https://api.paypal.com/v2/payments/captures/CAP-PP-1']]];

        $this->webhook('EV-4', 'PAYMENT.CAPTURE.REFUNDED', $refund('5.00'))->assertOk();
        $this->assertSame('paid', $order->fresh()->status);
        $this->webhook('EV-5', 'PAYMENT.CAPTURE.REFUNDED', $refund('14.50') + ['seller_payable_breakdown' => ['total_refunded_amount' => ['value' => '19.50']]])->assertOk();
        $this->assertSame('refunded', $order->fresh()->status);
        $this->actingAs($buyer)->get(route('app.purchases.download', [$order, $product->files->first()]))->assertNotFound();
        $this->webhook('EV-6', 'PAYMENT.CAPTURE.COMPLETED', $this->capture($order))->assertOk();
        $this->assertSame('refunded', $order->fresh()->status);
    }

    public function test_the_sale_record_survives_account_deletion(): void
    {
        $user = User::factory()->create();
        $order = $this->order($this->product(), $user, 'paid');
        $user->delete();
        $this->assertNull($order->fresh()->user_id);
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_admin_builds_publishes_and_protects_a_product(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['platform_role' => 'admin'])->save();
        $this->actingAs(User::factory()->create())->get('/admin/store')->assertForbidden();

        $this->actingAs($admin)->post('/admin/store', [
            'title' => 'حزمة', 'slug' => 'starter', 'summary' => 'ملخص', 'description' => 'وصف', 'includes' => "أول\n\nثانٍ", 'price' => '19.99',
        ])->assertSessionHasNoErrors();
        $product = StoreProduct::query()->where('slug', 'starter')->firstOrFail();
        $this->assertSame([1999, 'draft', ['أول', 'ثانٍ']], [$product->price, $product->status, $product->includes]);

        $this->patch("/admin/store/{$product->id}/status", ['status' => 'published'])->assertSessionHasErrors('status');
        $this->post("/admin/store/{$product->id}/files", ['file' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;')])->assertSessionHasErrors('file');
        $this->post("/admin/store/{$product->id}/files", ['file' => UploadedFile::fake()->create('دليل.pdf', 20, 'application/pdf')])->assertSessionHasNoErrors();
        $file = $product->files()->firstOrFail();
        Storage::disk(StoreProductFile::DISK)->assertExists($file->path);
        $this->patch("/admin/store/{$product->id}/status", ['status' => 'published'])->assertSessionHasNoErrors();
        $this->get("/admin/store/{$product->id}")->assertOk()->assertSee('دليل.pdf');
        $this->delete("/admin/store/{$product->id}/files/{$file->id}")->assertSessionHasErrors('file');

        $this->order($product, $admin, 'paid');
        $this->delete("/admin/store/{$product->id}")->assertSessionHasErrors('product');
        $this->get('/admin/store')->assertOk()->assertSee('starter')->assertSee('مدفوع');
        $this->assertSame(4, DB::table('audit_logs')->where('subject_type', 'store_product')->count() + 1);
    }

    public function test_purchase_mail_renders_without_exposing_a_file_link(): void
    {
        $order = $this->order($this->product(), User::factory()->create(), 'paid');
        $html = (new StorePurchaseReady($order))->render();
        $this->assertStringContainsString(route('app.purchases.index'), $html);
        $this->assertStringNotContainsString('/files/', $html);
    }
}

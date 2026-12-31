<?php

namespace Tests\Feature;

use App\Domain\Store\Models\StoreOrder;
use App\Domain\Store\Models\StoreProduct;
use App\Mail\StorePurchaseReady;
use App\Models\User;
use App\Support\LocalPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EnglishSiteAndCurrencyTest extends TestCase
{
    use RefreshDatabase;

    /** Requests use full addresses: a relative one would resolve against the previous request's /en base. */
    private const ROOT = 'http://localhost';

    private function product(string $slug = 'sales-page-review'): StoreProduct
    {
        $item = collect(require database_path('store-catalog.php'))->firstWhere('slug', $slug);

        return StoreProduct::query()->create(['price' => 3900] + $item + ['currency' => 'USD', 'status' => 'published', 'published_at' => now()]);
    }

    public function test_every_catalog_product_has_a_complete_english_version(): void
    {
        foreach (require database_path('store-catalog.php') as $item) {
            $english = $item['translations']['en'];
            foreach (['title', 'summary', 'description', 'includes'] as $field) {
                $this->assertNotEmpty($english[$field], $item['slug'].' '.$field);
            }
            $this->assertCount(count($item['questions'] ?? []), $english['questions'] ?? [], $item['slug']);
            $this->assertDoesNotMatchRegularExpression('/\p{Arabic}/u', json_encode($english, JSON_UNESCAPED_UNICODE));
        }
    }

    public function test_every_translatable_text_has_an_english_line(): void
    {
        $lines = json_decode(file_get_contents(lang_path('en.json')), true, flags: JSON_THROW_ON_ERROR);
        $files = array_merge(
            array_map(fn ($f) => $f->getPathname(), app('files')->allFiles(resource_path('views'))),
            array_map(fn ($f) => $f->getPathname(), app('files')->allFiles(app_path())),
        );
        foreach ($files as $file) {
            preg_match_all("/__\('((?:[^'\\\\]|\\\\.)*)'/u", file_get_contents($file), $found);
            foreach ($found[1] as $key) {
                if (preg_match('/\p{Arabic}/u', $key)) {
                    $this->assertArrayHasKey(str_replace("\\'", "'", $key), $lines, $file);
                }
            }
        }
    }

    public function test_english_pages_are_english_left_to_right_and_keep_their_prefix(): void
    {
        $this->product();
        foreach (['/en', '/en/store', '/en/store/sales-page-review', '/en/contact?product=sales-page-review', '/en/about', '/en/terms', '/en/privacy', '/en/login', '/en/register', '/en/forgot-password'] as $path) {
            $html = $this->get(self::ROOT.$path)->assertOk()->getContent();
            $this->assertStringContainsString('<html lang="en" dir="ltr">', $html, $path);
            $this->assertStringContainsString('href="'.self::ROOT.'/en/store"', $html, $path);
            $this->assertStringContainsString(self::ROOT.'/css/platform.css', $html, $path);
            // The brand mark, the language switch and the currency list's own language are the only Arabic left.
            $visible = strip_tags(preg_replace(['#<script.*?</script>#su', '#<style.*?</style>#su'], '', $html));
            $visible = str_replace(['العربية', 'أ'], '', $visible);
            $this->assertDoesNotMatchRegularExpression('/\p{Arabic}/u', $visible, $path);
        }
    }

    public function test_arabic_pages_are_unchanged_and_point_to_their_english_version(): void
    {
        $this->product();
        $this->get(self::ROOT.'/en/store')->assertSee('Sales page review');
        $this->get(self::ROOT.'/store')->assertOk()->assertSee('<html lang="ar" dir="rtl">', false)->assertSee('مراجعة صفحة البيع')
            ->assertSee('hreflang="en" href="'.self::ROOT.'/en/store"', false)->assertSee('hreflang="ar" href="'.self::ROOT.'/store"', false)
            ->assertDontSee('Sales page review');
        $this->get(self::ROOT.'/articles')->assertOk()->assertDontSee('rel="alternate" hreflang="en"', false);
    }

    public function test_pages_without_an_english_version_open_in_arabic(): void
    {
        $this->get(self::ROOT.'/en/articles?page=2')->assertRedirect(self::ROOT.'/articles?page=2');
        $this->get(self::ROOT.'/en/pricing')->assertRedirect(self::ROOT.'/pricing');
        $this->get(self::ROOT.'/english')->assertNotFound();
        $this->actingAs(User::factory()->create())->get(self::ROOT.'/en/dashboard')->assertRedirect(self::ROOT.'/en/app/purchases');
    }

    public function test_an_english_buyer_signs_in_and_returns_to_the_english_checkout(): void
    {
        $this->product();
        $user = User::factory()->create();
        $this->get(self::ROOT.'/en/app/store/sales-page-review/checkout')->assertRedirect(self::ROOT.'/en/login');
        $this->post(self::ROOT.'/en/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(self::ROOT.'/en/app/store/sales-page-review/checkout');
        $this->get(self::ROOT.'/en/app/store/sales-page-review/checkout')->assertOk()->assertSee('Review your order')->assertSee('$39');
        $this->get(self::ROOT.'/en/app/purchases')->assertOk()->assertSee('No purchases yet');
        $this->get(self::ROOT.'/en/profile')->assertOk()->assertSee('Change password');
    }

    public function test_an_email_verification_link_made_in_english_is_valid(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->get(self::ROOT.'/en/verify-email')->assertOk();
        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->assertStringStartsWith(self::ROOT.'/en/verify-email/', $link);
        $this->get($link)->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_price_follows_the_visitors_country_and_states_the_dollar_charge(): void
    {
        $this->product();
        $this->withUnencryptedCookie(LocalPrice::TIMEZONE_COOKIE, 'Asia/Riyadh')->get(self::ROOT.'/store/sales-page-review')->assertSee('≈ 146 ريال سعودي')->assertSee('السعر الفعلي 39 دولار');
        $this->withUnencryptedCookie(LocalPrice::TIMEZONE_COOKIE, 'Asia/Dubai')->get(self::ROOT.'/en/store/sales-page-review')->assertSee('≈ AED 143')->assertSee('The price is $39');
        $this->withUnencryptedCookie(LocalPrice::TIMEZONE_COOKIE, 'America/New_York')->get(self::ROOT.'/en/store/sales-page-review')->assertSee('$39')->assertDontSee('≈');
        $this->withUnencryptedCookie(LocalPrice::TIMEZONE_COOKIE, "x'; drop")->get(self::ROOT.'/store/sales-page-review')->assertOk()->assertSee('39 دولار');
        $this->withCookie(LocalPrice::COOKIE, 'QAR')->get(self::ROOT.'/store')->assertSee('≈ 142 ريال قطري');
    }

    public function test_a_floating_currency_needs_a_recent_plausible_rate(): void
    {
        $this->product();
        $cairo = fn () => $this->withUnencryptedCookie(LocalPrice::TIMEZONE_COOKIE, 'Africa/Cairo')->get(self::ROOT.'/store/sales-page-review')->assertOk();
        $cairo()->assertDontSee('≈');

        Http::fake(['cdn.jsdelivr.net/*' => Http::response(['usd' => ['egp' => 50, 'eur' => 900, 'sar' => 3.75]])]);
        $this->artisan('platform:update-currency-rates')->assertSuccessful();
        $this->assertArrayNotHasKey('EUR', Cache::get(LocalPrice::CACHE_KEY)['rates']);
        $cairo()->assertSee('≈ 1,950 جنيه مصري');

        $this->travel(15)->days();
        $cairo()->assertDontSee('≈');
    }

    public function test_visitor_can_choose_a_currency_and_go_back_to_automatic(): void
    {
        $this->from(self::ROOT.'/store')->post(self::ROOT.'/currency', ['currency' => 'AED'])->assertRedirect('/store')->assertCookie(LocalPrice::COOKIE, 'AED');
        $this->from(self::ROOT.'/store')->post(self::ROOT.'/currency', ['currency' => 'auto'])->assertCookieExpired(LocalPrice::COOKIE);
        $this->from(self::ROOT.'/store')->post(self::ROOT.'/currency', ['currency' => 'XXX'])->assertSessionHasErrors('currency');
    }

    public function test_the_english_order_is_charged_in_dollars_and_mailed_in_english(): void
    {
        config(['services.paypal' => ['client_id' => 'id', 'secret' => 's', 'webhook_id' => 'w', 'mode' => 'sandbox', 'base_url' => '']]);
        Http::fake(['*/v1/oauth2/token' => Http::response(['access_token' => 't']), '*/v2/checkout/orders' => Http::response(['id' => 'PP-9', 'links' => [['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/x']]])]);
        $this->product();
        $this->actingAs(User::factory()->create())->withUnencryptedCookie(LocalPrice::TIMEZONE_COOKIE, 'Asia/Riyadh')
            ->post(self::ROOT.'/en/app/store/sales-page-review/checkout', ['answers' => array_fill(0, 5, 'Answer')])->assertRedirect('https://www.sandbox.paypal.com/x');
        $order = StoreOrder::query()->sole();
        $this->assertSame([3900, 'USD', 'en', 'Sales page review'], [$order->amount, $order->currency, $order->locale, $order->product_title]);
        Http::assertSent(fn ($r) => ! str_contains($r->url(), 'orders') || (data_get($r->data(), 'purchase_units.0.amount.value') === '39.00'
            && data_get($r->data(), 'payment_source.paypal.experience_context.return_url') === self::ROOT.'/en/app/store/paypal/return'));

        $mail = (new StorePurchaseReady($order->fresh()))->locale('en');
        $mail->assertHasSubject('Your pack is ready to download: Sales page review');
        $mail->assertSeeInHtml('Order number:')->assertSeeInHtml('/en/app/purchases');
    }

    public function test_admin_edits_the_english_text(): void
    {
        $product = $this->product();
        $admin = User::factory()->create();
        $admin->forceFill(['platform_role' => 'admin'])->save();
        $this->actingAs($admin)->get(self::ROOT.'/admin/store/'.$product->id)->assertOk()->assertSee('Sales page review');
        $this->actingAs($admin)->put(self::ROOT.'/admin/store/'.$product->id, [
            'title' => $product->title, 'slug' => $product->slug, 'price' => '39', 'summary' => $product->summary, 'description' => $product->description,
            'delivery_days' => 5, 'max_open' => 3, 'questions' => implode("\n", $product->questions), 'en_title' => 'New name',
        ])->assertSessionHasNoErrors();
        $this->assertSame('New name', $product->fresh()->text('title', 'en'));
        $this->assertSame($product->summary, $product->fresh()->text('summary', 'en'));
    }

    public function test_free_pages_offer_the_matching_service_only_once_it_is_published(): void
    {
        $this->seed();
        $calculator = self::ROOT.'/tools/calculators/cac';
        $this->get($calculator)->assertOk()->assertDontSee('data-service-offer', false);
        $this->product('pricing-review');
        $this->get($calculator)->assertOk()->assertSee('data-service-offer', false)->assertSee('/store/pricing-review');
        $this->get(self::ROOT.'/')->assertOk()->assertSee('/store/pricing-review');
    }

    public function test_error_pages_and_sitemap_cover_both_languages(): void
    {
        $this->product();
        $this->get(self::ROOT.'/en/no-such-page')->assertNotFound()->assertSee('This page does not exist')->assertSee('href="/en/store"', false);
        $this->get(self::ROOT.'/no-such-page')->assertNotFound()->assertSee('الرابط لا يقابل صفحة')->assertSee('<html lang="ar"', false);
        $xml = $this->get(self::ROOT.'/sitemap.xml')->assertOk()->assertSee('<loc>'.self::ROOT.'/en</loc>', false)
            ->assertSee('<loc>'.self::ROOT.'/en/store/sales-page-review</loc>', false)->getContent();
        $this->assertNotFalse(simplexml_load_string($xml));
        app()->setLocale('en');
        $this->assertStringContainsString('We cannot show this page right now', view('errors.500')->render());
    }
}

<?php

namespace Tests\Feature;

use App\Domain\Store\Models\StoreOrder;
use App\Domain\Store\Models\StoreProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** One platform only, the one the visit came from, and never a claim that the follow was verified. */
class FollowStepTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/app/store/pack/checkout';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config()->set('platform.free', true);
        config()->set('platform.follow.x.url', 'https://x.com/athar-test');
        config()->set('platform.follow.tiktok.url', 'https://www.tiktok.com/@athar-test');
        StoreProduct::query()->create(['slug' => 'pack', 'type' => 'pack', 'title' => 'حزمة', 'summary' => 'م', 'description' => 'و', 'price' => 900, 'currency' => 'USD', 'status' => 'published']);
        $this->actingAs(User::factory()->create());
    }

    public static function arrivals(): array
    {
        return [
            'x link' => ['', 'https://t.co/abc', 'x', true], 'x utm' => ['?utm_source=twitter', null, 'x', true],
            'tiktok' => ['?utm_source=tiktok', null, 'tiktok', true], 'whatsapp' => ['?utm_source=whatsapp', null, 'whatsapp', true],
            'facebook' => ['', 'https://l.facebook.com/l.php', 'facebook', false], 'youtube' => ['', 'https://www.youtube.com/', 'youtube', false],
        ];
    }

    #[DataProvider('arrivals')]
    public function test_a_visitor_is_asked_for_the_platform_they_came_from_only(string $query, ?string $referer, string $key, bool $required): void
    {
        $this->get('/store/pack'.$query, $referer ? ['referer' => $referer] : [])->assertOk();
        $page = $this->get(self::URL)->assertOk()->assertViewIs('site.store.follow');
        $main = preg_replace('/<footer.*/su', '', $page->getContent());
        foreach (config('platform.follow') as $other => $platform) {
            $this->assertSame($other === $key, str_contains($main, 'تابعنا على '.$platform['ar']), $other);
        }

        $this->post(self::URL)->assertRedirect(self::URL);
        $this->assertSame(0, StoreOrder::query()->count());

        $done = $this->post('/app/store/pack/follow')->assertRedirect(self::URL);
        if ($required) {
            $done->assertCookieMissing('follow_step')->assertSessionHas('info');
            $this->get('/app/store/pack/follow')->assertRedirect(config("platform.follow.$key.url"));
            $done = $this->post('/app/store/pack/follow');
        }
        $done->assertCookie('follow_step', $key);
        $this->withCookie('follow_step', $key)->get(self::URL)->assertOk()->assertViewIs('site.store.checkout');
        $this->withCookie('follow_step', $key)->post(self::URL)->assertRedirect('/app/purchases');
        $this->assertSame(1, StoreOrder::query()->count());
    }

    public function test_there_is_no_step_for_other_visits_missing_accounts_or_paid_mode(): void
    {
        $this->get(self::URL)->assertViewIs('site.store.checkout');
        $this->get('/store/pack?utm_source=google');
        $this->get(self::URL)->assertViewIs('site.store.checkout');
        config()->set('platform.follow.x.url', null);
        $this->get('/store/pack?utm_source=x');
        $this->get(self::URL)->assertViewIs('site.store.checkout');
        $this->get('/store/pack?utm_source=facebook');
        config()->set('platform.free', false);
        $this->get(self::URL)->assertViewIs('site.store.checkout');
    }
}

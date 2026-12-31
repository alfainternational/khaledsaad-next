<?php

namespace Tests\Feature;

use App\Domain\Content\Models\ContentItem;
use App\Domain\Store\Models\StoreProduct;
use App\Domain\Store\Models\StoreProductFile;
use Database\Seeders\PricingArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PricingArticleTest extends TestCase
{
    use RefreshDatabase;

    public function test_pricing_guide_leads_to_the_calculator_and_the_pack_and_keeps_editor_changes(): void
    {
        $this->seed();
        Storage::fake(StoreProductFile::DISK);
        foreach (['pricing-profit-kit', 'freelancer-client-kit'] as $slug) {
            Storage::disk(StoreProductFile::DISK)->put("store-packs/{$slug}/fixture.txt", 'test fixture');
        }
        $this->artisan('platform:store-sync')->assertSuccessful();
        StoreProduct::query()->where('slug', 'pricing-profit-kit')->sole()->update(['status' => 'published']);
        $this->get('/articles/how-to-price-your-product')->assertOk()
            ->assertSee('77.32')->assertSee('104.17')->assertSee('12.30')
            ->assertSee('/tools/calculators/product-price', false)
            ->assertSee('/store/pricing-profit-kit', false)
            ->assertSee('FAQPage', false)
            ->assertDontSee('/store/marketing-plan-30-days', false);

        ContentItem::query()->where('slug', 'how-to-price-your-product')->update(['title' => 'عنوان المحرر']);
        $this->seed(PricingArticleSeeder::class);
        $this->assertSame('عنوان المحرر', ContentItem::query()->where('slug', 'how-to-price-your-product')->sole()->title);
    }

    public function test_article_video_appears_only_after_it_is_published(): void
    {
        $this->seed();
        $key = 'platform.article_videos';
        $videos = config($key);
        $videos['how-to-price-your-product']['id'] = null;
        config([$key => $videos]);
        $this->get('/articles/how-to-price-your-product')->assertOk()->assertDontSee('VideoObject', false);

        $videos['how-to-price-your-product']['id'] = 'abcdefghijk';
        config([$key => $videos]);
        $page = $this->get('/articles/how-to-price-your-product')->assertOk()
            ->assertSee('data-video="abcdefghijk"', false)->assertSee('VideoObject', false);
        $this->assertStringContainsString("frame-src 'self' https://www.youtube-nocookie.com", $page->headers->get('Content-Security-Policy'));
        $other = ContentItem::query()->published()->where('section', 'articles')->where('slug', '!=', 'how-to-price-your-product')->firstOrFail();
        $this->get('/articles/'.$other->slug)->assertOk()->assertDontSee('data-video=', false);
    }

    public function test_reviewed_wording_reaches_an_existing_article_without_touching_editor_changes(): void
    {
        $this->seed();
        $migration = require database_path('migrations/2026_12_31_000500_clarify_pricing_article_and_calculator.php');
        $article = fn () => ContentItem::query()->where('slug', 'how-to-price-your-product')->sole();
        $fresh = $article()->only(['tldr', 'body', 'faq']);

        $migration->down();
        $this->assertStringContainsString('ربحك يبدأ من القطعة الرابعة والعشرين', $article()->body);
        $this->assertNotSame($fresh['faq'], $article()->faq);

        $migration->up();
        $this->assertSame($fresh, $article()->only(['tldr', 'body', 'faq']));

        $article()->update(['body' => 'نص المحرر']);
        $migration->up();
        $this->assertSame('نص المحرر', $article()->body);
    }
}

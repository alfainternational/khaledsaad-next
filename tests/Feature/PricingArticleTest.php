<?php

namespace Tests\Feature;

use App\Domain\Content\Models\ContentItem;
use App\Domain\Store\Models\StoreProduct;
use Database\Seeders\PricingArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingArticleTest extends TestCase
{
    use RefreshDatabase;

    public function test_pricing_guide_leads_to_the_calculator_and_the_pack_and_keeps_editor_changes(): void
    {
        $this->seed();
        $this->artisan('platform:store-sync');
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
}

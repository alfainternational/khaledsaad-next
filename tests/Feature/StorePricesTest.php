<?php

namespace Tests\Feature;

use App\Domain\Store\Models\StoreProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorePricesTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_products_move_to_the_catalogue_price_but_an_edited_price_stays(): void
    {
        $catalog = collect(require database_path('store-catalog.php'));
        $old = ['sales-page-review' => 3900, 'pricing-review' => 4500, 'marketing-plan-30-days' => 6900, 'automate-one-task' => 7900, 'pricing-profit-kit' => 1500, 'freelancer-client-kit' => 2500];
        foreach ($catalog as $item) {
            StoreProduct::query()->create(['price' => $old[$item['slug']]] + $item + ['currency' => 'USD', 'status' => 'published', 'published_at' => now()]);
        }
        $migration = require database_path('migrations/2026_12_31_001100_lower_store_and_plan_prices.php');
        $migration->up();
        $this->assertEquals(['freelancer-client-kit' => 2500] + $catalog->pluck('price', 'slug')->all(), StoreProduct::query()->pluck('price', 'slug')->all());
        $this->get('/store')->assertSee('9 دولارات')->assertSee('12 دولار');

        $migration->down();
        $this->assertSame(3900, StoreProduct::query()->where('slug', 'sales-page-review')->value('price'));
    }
}

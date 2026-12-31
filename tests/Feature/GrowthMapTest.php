<?php

namespace Tests\Feature;

use App\Domain\Growth\Services\GrowthMap;
use App\Domain\Lab\Models\Tool;
use App\Domain\Store\Models\StoreProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GrowthMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_published_tool_is_on_the_map_and_every_link_opens(): void
    {
        $this->seed();
        $paths = app(GrowthMap::class)->paths();
        $items = collect($paths)->flatMap(fn ($path) => collect($path['goals'])->flatMap(fn ($goal) => $goal['items']))->keyBy('ref');

        $this->assertSame(['pricing', 'marketing', 'customer', 'operations', 'learning'], array_column($paths, 'key'));
        foreach (Tool::query()->where('is_published', true)->where('slug', '!=', 'lesson-lab')->pluck('slug') as $slug) {
            $this->assertTrue($items->has('tool:'.$slug), $slug.' is missing from the map');
        }
        foreach ($items as $item) {
            $this->get($item['url'])->assertOk();
            $this->assertSame($item['inside'], str_starts_with((string) parse_url($item['url'], PHP_URL_PATH), '/tools/'), $item['ref']);
        }

        // Works as plain links without JavaScript.
        $this->get('/')->assertOk()->assertSee('خريطة النمو')->assertSee('سعّر منتجاتك')->assertSee('href="'.route('tools.pricing').'"', false);
    }

    public function test_unpublished_items_leave_the_map(): void
    {
        $this->seed();
        Tool::query()->where('slug', 'brand-profile')->update(['is_published' => false]);
        StoreProduct::query()->where('slug', 'pricing-profit-kit')->update(['status' => 'draft']);
        $map = json_encode(app(GrowthMap::class)->paths(), JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('tool:brand-profile', $map);
        $this->assertStringNotContainsString('store:pricing-profit-kit', $map);
        $this->assertStringNotContainsString('وحّد هوية مشروعك', $map, 'a goal with no items disappears');
    }

    public function test_progress_belongs_to_the_account_and_accepts_known_items_only(): void
    {
        $this->postJson('/map/marks', ['items' => ['tool:roas'], 'done' => true])->assertUnauthorized();

        [$one, $two] = User::factory()->count(2)->create();
        $this->actingAs($one)->postJson('/map/marks', ['items' => ['tool:roas', 'tool:ltv'], 'done' => true])->assertOk();
        $this->postJson('/map/marks', ['items' => ['tool:roas'], 'done' => true])->assertOk(); // twice is still once
        $this->postJson('/map/marks', ['items' => ['tool:ltv'], 'done' => false])->assertOk()->assertExactJson(['marks' => ['tool:roas']]);
        $this->postJson('/map/marks', ['items' => ['<script>'], 'done' => true])->assertUnprocessable();
        $this->get('/')->assertSee('data-marks="[&quot;tool:roas&quot;]"', false);

        $this->actingAs($two)->get('/')->assertSee('data-marks="[]"', false);
    }

    public function test_reviewed_wording_reaches_existing_rows_but_not_edited_ones(): void
    {
        $this->seed();
        $product = StoreProduct::query()->firstOrNew(['slug' => 'pricing-profit-kit'], ['title' => 'حزمة', 'description' => 'وصف', 'price' => 1500, 'currency' => 'USD', 'status' => 'draft']);
        $product->fill(['summary' => 'ملف يحسب التكلفة وأقل سعر بلا خسارة والسعر المقترح.', 'includes' => ['نص عدّله المحرر']])->save();
        $tool = Tool::query()->where('slug', 'discount-impact')->firstOrFail();
        $tool->update(['description' => 'وصف عدّله المحرر']);

        (require database_path('migrations/2026_12_31_000900_apply_reviewed_pricing_wording.php'))->up();

        $this->assertStringContainsString('يغطي تكاليف المنتج والرسوم المدرجة', $product->fresh()->summary);
        $this->assertSame(['نص عدّله المحرر'], $product->fresh()->includes);
        $this->assertSame('وصف عدّله المحرر', $tool->fresh()->description);
    }
}

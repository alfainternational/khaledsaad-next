<?php

namespace Tests\Feature;

use App\Domain\Lab\Models\PricedProduct;
use App\Domain\Lab\Services\PricingSheet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PricingSheetTest extends TestCase
{
    use RefreshDatabase;

    private const CANDLE = ['name' => 'شمعة', 'cost' => 60, 'packaging' => 5, 'shipping' => 10, 'fees' => 3, 'margin' => 25, 'price' => 100];

    public function test_visitor_adds_edits_and_removes_products_without_an_account(): void
    {
        $this->get('/tools/pricing')->assertOk()->assertSee('القائمة فارغة')->assertHeader('Cache-Control', 'no-store, private');
        $this->post('/tools/pricing', self::CANDLE)->assertRedirect(route('tools.pricing').'#products');
        $this->post('/tools/pricing', ['name' => 'كوب', 'price' => 70] + self::CANDLE);
        // 100 × 0.97 − 75 = 22.00 · 75 ÷ 0.72 → 104.17 · 70 × 0.97 − 75 = −7.10
        $this->get('/tools/pricing')->assertSeeInOrder(['كوب', 'يخسر', '-7.10', 'شمعة', 'أقل من هدفك', '22.00', '22.0٪', '104.17']);
        $this->assertDatabaseCount('priced_products', 0);

        $id = array_key_first(session('pricing.products'));
        $this->get('/tools/pricing?edit='.$id)->assertSee('عدّل المنتج')->assertSee('value="شمعة"', false);
        $this->put('/tools/pricing/'.$id, ['price' => 110] + self::CANDLE)->assertRedirect();
        $this->get('/tools/pricing')->assertSee('يحقق هدفك: 1');
        $this->delete('/tools/pricing/'.$id)->assertRedirect();
        $this->get('/tools/pricing')->assertDontSee('شمعة')->assertSee('كوب');
    }

    public function test_discount_applies_to_every_product_and_bad_queries_are_ignored(): void
    {
        $this->post('/tools/pricing', self::CANDLE);
        $this->get('/tools/pricing?discount=10')->assertSee('90.00')->assertSee('12.30');
        $this->get('/tools/pricing?discount[]=1&sort[]=x&edit[]=y')->assertOk();
    }

    public function test_input_is_validated(): void
    {
        $this->post('/tools/pricing', ['name' => '', 'cost' => 5])->assertSessionHasErrors('name');
        $this->post('/tools/pricing', ['name' => 'أ'])->assertSessionHasErrors('cost');
        $this->post('/tools/pricing', ['name' => 'أ', 'cost' => -1])->assertSessionHasErrors('cost');
        $this->post('/tools/pricing', ['name' => 'أ', 'cost' => [1]])->assertSessionHasErrors('cost');
        $this->post('/tools/pricing', ['name' => 'أ', 'cost' => 1, 'fees' => 100])->assertSessionHasErrors('fees');
    }

    public function test_products_follow_the_visitor_into_the_account_and_survive_logout(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Test-pass-123')]);
        $this->post('/tools/pricing', self::CANDLE);
        $this->get('/tools/pricing/save')->assertRedirect(route('login'));
        $this->post('/login', ['email' => $user->email, 'password' => 'Test-pass-123'])->assertRedirect(route('tools.pricing.save'));
        $this->assertDatabaseHas('priced_products', ['user_id' => $user->id, 'name' => 'شمعة']);
        $this->post('/logout');
        $this->get('/tools/pricing')->assertDontSee('شمعة');
        $this->post('/login', ['email' => $user->email, 'password' => 'Test-pass-123']);
        $this->get('/tools/pricing')->assertSee('شمعة')->assertSee('محفوظة في حسابك');
        $this->assertDatabaseCount('priced_products', 1);
    }

    public function test_accounts_cannot_see_or_change_each_other(): void
    {
        $this->actingAs(User::factory()->create())->post('/tools/pricing', self::CANDLE);
        $id = PricedProduct::query()->value('public_id');
        $this->actingAs(User::factory()->create());
        $this->get('/tools/pricing')->assertDontSee('شمعة');
        $this->get('/tools/pricing/export')->assertDontSee('شمعة');
        $this->put('/tools/pricing/'.$id, ['name' => 'مسروق'] + self::CANDLE)->assertNotFound();
        $this->delete('/tools/pricing/'.$id)->assertNotFound();
        $this->assertDatabaseHas('priced_products', ['public_id' => $id, 'name' => 'شمعة']);
    }

    public function test_the_list_is_capped(): void
    {
        $this->actingAs(User::factory()->create());
        for ($i = 0; $i < PricingSheet::MAX_PRODUCTS; $i++) {
            $this->post('/tools/pricing', self::CANDLE);
        }
        $this->post('/tools/pricing', self::CANDLE)->assertSessionHasErrors('sheet');
        $this->assertDatabaseCount('priced_products', PricingSheet::MAX_PRODUCTS);
    }

    public function test_export_opens_in_excel_and_cannot_carry_a_formula(): void
    {
        $this->post('/tools/pricing', ['name' => '=1+1'] + self::CANDLE);
        $csv = $this->get('/tools/pricing/export')->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->getContent();
        $this->assertStringStartsWith("\u{FEFF}", $csv);
        $this->assertStringNotContainsString('بعد خصم', $csv);
        $this->get('/tools/pricing?discount=10')->assertSee('نزّل القائمة مع الخصم');
        $trial = $this->get('/tools/pricing/export')->getContent();
        $this->assertStringContainsString('السعر بعد خصم 10%', $trial);
        $this->assertStringContainsString('90.00,12.30', $trial);
        $this->assertStringContainsString("'=1+1,75.00,3.00,25.00,77.32,104.17,100.00,22.00,22.0", $csv);
    }
}

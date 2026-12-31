<?php

namespace Tests\Feature;

use App\Domain\Content\Models\NewsletterSubscriber;
use App\Domain\Growth\Models\WeeklyPackage;
use App\Domain\Growth\Services\GrowthMap;
use App\Domain\Growth\Services\WeeklyImpact;
use App\Mail\WeeklyImpactMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WeeklyImpactTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['platform.weekly_enabled' => true]);
    }

    private function subscriber(string $email, ?array $interests = null, bool $confirmed = true): NewsletterSubscriber
    {
        return NewsletterSubscriber::query()->create(['email' => $email, 'token' => 'token-'.$email, 'interests' => $interests, 'confirmed_at' => $confirmed ? now() : null]);
    }

    public function test_page_previews_real_packages_and_saves_the_choices(): void
    {
        Mail::fake();
        $this->assertSame(8, app(WeeklyImpact::class)->packages()->count(), 'every seeded package points at a published tool');
        $items = app(GrowthMap::class)->items();
        WeeklyPackage::query()->pluck('reading')->filter()->each(fn ($ref) => $this->assertArrayHasKey($ref, $items));
        $this->get('/weekly')->assertOk()->assertSee('اعرف ما يبقى لك من كل عملية بيع')->assertSee('تجربة العميل')->assertDontSee('value="learning"', false);

        $this->post('/newsletter', ['email' => 'a@example.com', 'source' => 'weekly', 'interests' => ['customer', 'customer']])->assertRedirect(route('weekly.show').'#weekly');
        $this->assertSame(['customer'], NewsletterSubscriber::query()->sole()->interests);
        $this->post('/newsletter', ['email' => 'b@example.com', 'interests' => ['<b>']])->assertSessionHasErrors('interests.0');
    }

    public function test_one_message_a_week_by_interest_without_repeats(): void
    {
        Mail::fake();
        $this->subscriber('all@example.com');
        $this->subscriber('customer@example.com', ['customer']);
        $this->subscriber('waiting@example.com', null, false);
        $gone = $this->subscriber('gone@example.com');
        $gone->update(['unsubscribed_at' => now()]);

        $subjects = ['all@example.com' => [], 'customer@example.com' => []];
        for ($week = 0; $week < 10; $week++) {
            Mail::fake();
            $this->artisan('platform:send-weekly')->assertSuccessful();
            $this->artisan('platform:send-weekly')->assertSuccessful(); // a repeated run adds nothing
            Mail::assertNotQueued(WeeklyImpactMail::class, fn ($mail) => $mail->hasTo('waiting@example.com') || $mail->hasTo('gone@example.com'));
            foreach (Mail::queued(WeeklyImpactMail::class) as $mail) {
                foreach (array_keys($subjects) as $email) {
                    $mail->hasTo($email) && $subjects[$email][] = $mail->package->subject;
                }
            }
            $this->travel(6)->days();
            Mail::fake();
            $this->artisan('platform:send-weekly');
            Mail::assertNothingQueued();
            $this->travel(25)->hours();
        }
        $this->assertSame(WeeklyPackage::published()->pluck('subject')->all(), $subjects['all@example.com']);
        $this->assertSame(WeeklyPackage::published()->where('topic', 'customer')->pluck('subject')->all(), $subjects['customer@example.com']);
    }

    public function test_nothing_leaves_while_sending_is_off_or_after_unsubscribing(): void
    {
        config(['platform.weekly_enabled' => false]);
        Mail::fake();
        $subscriber = $this->subscriber('a@example.com');
        $this->artisan('platform:send-weekly')->assertSuccessful();
        Mail::assertNothingQueued();

        $mail = new WeeklyImpactMail(WeeklyPackage::published()->first(), $subscriber->token);
        $html = $mail->render();
        foreach ([route('weekly.manage', $subscriber->token), route('newsletter.unsubscribe', $subscriber->token), route('tools.calculator', 'product-price')] as $url) {
            $this->assertStringContainsString($url, $html);
        }
        $this->assertStringContainsString('dir="rtl"', $html);
        $this->assertStringNotContainsString('Laravel', $html);
        $this->assertStringContainsString('One-Click', $mail->headers()->text['List-Unsubscribe-Post']);

        $this->post('/newsletter/unsubscribe/'.$subscriber->token)->assertOk();
        $this->assertFalse($subscriber->fresh()->isActive());
        $this->assertNull($mail->to('a@example.com')->send(new MailManager($this->app)));
    }

    public function test_choices_change_from_the_mail_link_or_the_owner_account_only(): void
    {
        $subscriber = $this->subscriber('me@example.com', ['pricing']);
        $this->get('/weekly/'.$subscriber->token)->assertOk()->assertSee('احفظ اهتماماتي');
        $this->put('/weekly/'.$subscriber->token, ['interests' => ['marketing']])->assertRedirect();
        $this->assertSame(['marketing'], $subscriber->fresh()->interests);
        $this->put('/weekly/unknown', ['interests' => []])->assertNotFound();

        $this->actingAs(User::factory()->create(['email' => 'me@example.com']))->get('/weekly')->assertSee($subscriber->token);
        $this->actingAs(User::factory()->unverified()->create(['email' => 'other@example.com']))->get('/weekly')->assertDontSee($subscriber->token);
        $this->subscriber('other@example.com');
        $this->get('/weekly')->assertDontSee('token-other@example.com');
    }

    public function test_editors_manage_packages_and_learners_cannot(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/weekly')->assertForbidden();
        $editor = User::factory()->create();
        $editor->forceFill(['platform_role' => 'editor'])->save();
        $this->subscriber('hidden@example.com');
        $this->actingAs($editor)->get('/admin/weekly')->assertOk()->assertSee('1 مشترك مؤكّد')->assertDontSee('hidden@example.com');
        $data = ['position' => 9, 'topic' => 'learning', 'title' => 'عنوان', 'subject' => 'رسالة جديدة', 'task' => 'مهمة', 'button' => 'ابدأ', 'item' => 'tool:roas'];
        $this->get('/admin/weekly/create')->assertOk();
        $this->post('/admin/weekly', $data)->assertRedirect(route('admin.weekly.index'));
        $package = WeeklyPackage::query()->where('subject', 'رسالة جديدة')->sole();
        $this->assertFalse($package->is_published);
        $this->get('/admin/weekly/'.$package->id)->assertOk();
        $this->put('/admin/weekly/'.$package->id, ['is_published' => '1'] + $data)->assertRedirect();
        $this->assertTrue($package->fresh()->is_published);
        $this->put('/admin/weekly/'.$package->id, ['item' => 'tool:nope'] + $data)->assertSessionHasErrors('item');
        $this->assertDatabaseHas('audit_logs', ['action' => 'weekly.package_saved', 'subject_id' => (string) $package->id]);
    }
}

<?php

namespace App\Domain\Growth\Services;

use App\Domain\Content\Models\NewsletterSubscriber;
use App\Domain\Growth\Models\WeeklyPackage;
use App\Mail\WeeklyImpactMail;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * أثر الأسبوعي: رسالة واحدة كل سبعة أيام لمن أكّد بريده، من المواضيع التي اختارها، ولا تتكرر رسالة لنفس المشترك.
 */
class WeeklyImpact
{
    public const DAYS = 7;

    public function __construct(private readonly GrowthMap $map) {}

    /** Published packages whose tool still exists, with their links resolved. @return Collection<int, WeeklyPackage> */
    public function packages(): Collection
    {
        $items = $this->map->items();

        return WeeklyPackage::published()->get()->filter(fn (WeeklyPackage $package) => isset($items[$package->item]))->values();
    }

    /** Topics that have something to send. An empty topic is never offered. @return array<string, string> */
    public function topics(): array
    {
        return array_intersect_key(GrowthMap::titles(), $this->packages()->pluck('topic', 'topic')->all());
    }

    /** @param list<string>|null $interests null means everything */
    public function next(NewsletterSubscriber $subscriber): ?WeeklyPackage
    {
        $sent = DB::table('weekly_sends')->where('newsletter_subscriber_id', $subscriber->id)->pluck('weekly_package_id')->all();

        return $this->packages()->first(fn (WeeklyPackage $package) => ! in_array($package->id, $sent, true)
            && (empty($subscriber->interests) || in_array($package->topic, $subscriber->interests, true)));
    }

    /** @return int messages queued */
    public function sendDue(): int
    {
        $count = 0;
        NewsletterSubscriber::query()->whereNotNull('confirmed_at')->whereNull('unsubscribed_at')
            ->whereNotExists(fn ($q) => $q->from('weekly_sends')->whereColumn('newsletter_subscriber_id', 'newsletter_subscribers.id')->where('created_at', '>', now()->subDays(self::DAYS)))
            ->chunkById(100, function (Collection $subscribers) use (&$count): void {
                foreach ($subscribers as $subscriber) {
                    $package = $this->next($subscriber);
                    // The row is the claim: a second run of the schedule finds it and sends nothing.
                    if ($package && DB::table('weekly_sends')->insertOrIgnore(['newsletter_subscriber_id' => $subscriber->id, 'weekly_package_id' => $package->id, 'created_at' => now()]) === 1) {
                        Mail::to($subscriber->email)->queue(new WeeklyImpactMail($package, $subscriber->token));
                        $count++;
                    }
                }
            });

        return $count;
    }
}

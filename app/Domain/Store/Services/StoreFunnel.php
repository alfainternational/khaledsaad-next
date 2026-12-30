<?php

namespace App\Domain\Store\Services;

use App\Domain\Insights\Models\LearnerEvent;
use App\Domain\Insights\Services\EventRecorder;
use App\Domain\Store\Models\StoreOrder;
use App\Domain\Store\Models\StoreProduct;
use App\Support\Viewer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** From product view to money kept, per product and per traffic source. Money comes from orders only, never from events. */
class StoreFunnel
{
    public const SESSION_KEY = 'visit_source';

    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|curl|wget|python|headless|monitor/i';

    public function __construct(private readonly EventRecorder $events) {}

    /** utm_source when present, else the referring host; null for internal or direct visits. */
    public static function sourceOf(Request $request): ?string
    {
        $utm = $request->query('utm_source');
        if (is_string($utm)) {
            $clean = Str::limit(preg_replace('/[^a-z0-9._-]/', '', Str::lower($utm)), 60, '');

            return $clean === '' ? null : $clean;
        }
        $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        if (! is_string($host) || strcasecmp($host, $request->getHost()) === 0 || Str::endsWith(Str::lower($host), 'paypal.com')) {
            return null;
        }
        $clean = preg_replace('/[^a-z0-9.-]/', '', preg_replace('/^(www|m|l|lm)\./', '', Str::lower($host)));

        return $clean === '' ? null : Str::limit($clean, 60, '');
    }

    public static function source(Request $request): string
    {
        return (string) $request->session()->get(self::SESSION_KEY, 'direct');
    }

    /** Counting must never break a sale, and the team's own visits and robots are not customers. */
    public function track(Request $request, string $event, StoreProduct $product): void
    {
        if (preg_match(self::BOTS, (string) $request->userAgent()) || in_array($request->user()?->platform_role, Viewer::STAFF_ROLES, true)) {
            return;
        }
        rescue(fn () => $this->events->record($request, $event, ['meta' => ['product' => $product->slug, 'source' => self::source($request)]]));
    }

    /** @return array{products: array<string, array<string, int>>, sources: array<string, array<string, int>>} */
    public function report(int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);
        $empty = ['viewers' => 0, 'requests' => 0, 'checkouts' => 0, 'paid' => 0, 'delivered' => 0, 'refunded' => 0, 'net' => 0];
        $products = StoreProduct::query()->orderBy('position')->orderBy('id')->pluck('slug', 'id')->all();
        $report = ['products' => array_fill_keys(array_values($products), $empty), 'sources' => []];
        $columns = ['store.viewed' => 'viewers', 'store.requested' => 'requests', 'store.checkout' => 'checkouts'];

        $seen = [];
        $events = LearnerEvent::query()->whereIn('event', array_keys($columns))->where('created_at', '>=', $since)
            ->select(['id', 'event', 'session_token', 'meta'])->lazyById();
        foreach ($events as $event) {
            $slug = (string) ($event->meta['product'] ?? '');
            $source = (string) ($event->meta['source'] ?? 'direct');
            $column = $columns[$event->event];
            // One visitor counts once per product and step, however often the page is reloaded.
            if (isset($report['products'][$slug]) && ! isset($seen[$k = "p|$slug|$column|$event->session_token"])) {
                $seen[$k] = true;
                $report['products'][$slug][$column]++;
            }
            if (! isset($seen[$k = "s|$source|$column|$event->session_token"])) {
                $seen[$k] = true;
                $report['sources'][$source] ??= $empty;
                $report['sources'][$source][$column]++;
            }
        }

        $orders = StoreOrder::query()->where('is_test', false)->whereIn('status', ['paid', 'refunded'])->where('paid_at', '>=', $since)
            ->get(['store_product_id', 'source', 'status', 'type', 'amount', 'currency', 'delivered_at', 'downloads_count']);
        foreach ($orders as $order) {
            $source = $order->source ?? 'direct';
            $report['sources'][$source] ??= $empty;
            $slug = $products[$order->store_product_id] ?? null;
            $targets = $slug === null ? [&$report['sources'][$source]] : [&$report['sources'][$source], &$report['products'][$slug]];
            foreach ($targets as &$row) {
                $row['paid']++;
                $row['refunded'] += $order->status === 'refunded' ? 1 : 0;
                $row['delivered'] += ($order->isService() ? $order->delivered_at !== null : $order->downloads_count > 0) ? 1 : 0;
                $row['net'] += $order->status === 'paid' && $order->currency === 'USD' ? $order->amount : 0;
            }
            unset($row, $targets);
        }
        uasort($report['sources'], fn (array $a, array $b) => [$b['net'], $b['viewers']] <=> [$a['net'], $a['viewers']]);

        return $report;
    }
}

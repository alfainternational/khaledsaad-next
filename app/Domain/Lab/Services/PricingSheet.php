<?php

namespace App\Domain\Lab\Services;

use App\Domain\Lab\Models\PricedProduct;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * قائمة تسعير المنتجات — /tools/pricing. A visitor's products live in the session; signing in moves them to the account.
 * Every figure comes from Calculators::productPrice, so this page and the single-product calculator cannot disagree.
 */
class PricingSheet
{
    public const MAX_PRODUCTS = 20;

    public const COSTS = ['cost', 'packaging', 'shipping', 'marketing', 'returns', 'other'];

    public const FIELDS = [...self::COSTS, 'fees', 'margin', 'price'];

    /** Worst first: this is also the order of the default sort. */
    public const STATUSES = [
        'loss' => ['يخسر', 'verdict-outside'],
        'impossible' => ['الهدف غير ممكن', 'verdict-outside'],
        'below' => ['أقل من هدفك', 'verdict-edge'],
        'unpriced' => ['بلا سعر حالي', 'verdict-edge'],
        'on_target' => ['يحقق هدفك', 'verdict-within'],
    ];

    private const SESSION_KEY = 'pricing.products';

    /** @return array<string, array{name: string, inputs: array<string, float>}> keyed by public id, oldest first */
    public function products(?User $user, Session $session): array
    {
        if ($user === null) {
            return (array) $session->get(self::SESSION_KEY, []);
        }

        return PricedProduct::query()->where('user_id', $user->id)->orderBy('id')->get()
            ->mapWithKeys(fn (PricedProduct $p) => [$p->public_id => ['name' => $p->name, 'inputs' => $p->inputs]])->all();
    }

    /** @return bool false when the list is full */
    public function add(?User $user, Session $session, string $name, array $inputs): bool
    {
        $products = $this->products($user, $session);
        if (count($products) >= self::MAX_PRODUCTS) {
            return false;
        }
        $id = (string) Str::uuid();
        if ($user === null) {
            $session->put(self::SESSION_KEY, $products + [$id => ['name' => $name, 'inputs' => $inputs]]);
        } else {
            PricedProduct::query()->create(['public_id' => $id, 'user_id' => $user->id, 'name' => $name, 'inputs' => $inputs]);
        }

        return true;
    }

    /** @return bool false when this visitor has no such product */
    public function update(?User $user, Session $session, string $id, string $name, array $inputs): bool
    {
        if ($user !== null) {
            $product = PricedProduct::query()->where('user_id', $user->id)->where('public_id', $id)->first();

            return $product !== null && $product->update(['name' => $name, 'inputs' => $inputs]);
        }
        $products = $this->products(null, $session);
        if (! isset($products[$id])) {
            return false;
        }
        $products[$id] = ['name' => $name, 'inputs' => $inputs];
        $session->put(self::SESSION_KEY, $products);

        return true;
    }

    public function remove(?User $user, Session $session, string $id): bool
    {
        if ($user !== null) {
            return PricedProduct::query()->where('user_id', $user->id)->where('public_id', $id)->delete() > 0;
        }
        $products = $this->products(null, $session);
        $found = isset($products[$id]);
        unset($products[$id]);
        $session->put(self::SESSION_KEY, $products);

        return $found;
    }

    /** Called on login. What does not fit stays in the session instead of being dropped. */
    public function moveToAccount(User $user, Session $session): void
    {
        $products = $this->products(null, $session);
        if ($products === []) {
            return;
        }
        $free = self::MAX_PRODUCTS - PricedProduct::query()->where('user_id', $user->id)->count();
        foreach (array_slice($products, 0, max(0, $free), true) as $id => $product) {
            PricedProduct::query()->firstOrCreate(['user_id' => $user->id, 'public_id' => $id], ['name' => $product['name'], 'inputs' => $product['inputs']]);
            unset($products[$id]);
        }
        $products === [] ? $session->forget(self::SESSION_KEY) : $session->put(self::SESSION_KEY, $products);
    }

    /** @return Collection<int, array<string, mixed>> */
    public function analyse(array $products, float $discount = 0, string $sort = 'status'): Collection
    {
        $rows = collect($products)->map(function (array $product, string $id) use ($discount) {
            $inputs = $product['inputs'];
            $price = (float) ($inputs['price'] ?? 0);
            $values = Calculators::productPrice($inputs)['values'];
            $discounted = $price > 0 ? round($price * (1 - $discount / 100), 2) : null;

            return [
                'id' => $id, 'name' => $product['name'], 'inputs' => $inputs, 'price' => $price > 0 ? $price : null,
                'fees' => (float) ($inputs['fees'] ?? 0), 'goal' => (float) ($inputs['margin'] ?? 0),
                'margin' => $values['profit'] === null ? null : $values['profit'] / $price * 100,
                'discounted' => $discounted,
                'discounted_profit' => $discounted > 0 ? Calculators::productPrice(['price' => $discounted] + $inputs)['values']['profit'] : null,
                'status' => match (true) {
                    $values['profit'] !== null && $values['profit'] < 0 => 'loss',
                    $values['target'] === null => 'impossible',
                    $values['profit'] === null => 'unpriced',
                    $price >= $values['target'] => 'on_target',
                    default => 'below',
                },
            ] + $values;
        });
        $order = array_flip(array_keys(self::STATUSES));

        return (match ($sort) {
            'name' => $rows->sortBy('name', SORT_NATURAL),
            'profit' => $rows->sortByDesc(fn ($r) => $r['profit'] ?? -INF),
            'margin' => $rows->sortBy(fn ($r) => $r['margin'] ?? INF),
            default => $rows->sortBy([fn ($a, $b) => [$order[$a['status']], $a['margin'] ?? INF] <=> [$order[$b['status']], $b['margin'] ?? INF]]),
        })->values();
    }

    /** Excel opens this directly: BOM for Arabic, and no cell may start a formula. */
    public static function csv(Collection $rows, float $discount = 0): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\u{FEFF}");
        $trial = rtrim(rtrim(number_format($discount, 1, '.', ''), '0'), '.');
        fputcsv($handle, ['المنتج', 'تكاليف الطلب قبل رسوم الدفع', 'الرسوم %', 'الهامش المطلوب %', 'أقل سعر يغطي التكاليف والرسوم', 'السعر الذي يحقق هامشك', 'سعرك الحالي', 'المتبقي من الطلب', 'هامشك الحالي %', 'الحالة', ...($discount > 0 ? ["السعر بعد خصم {$trial}%", 'المتبقي بعد الخصم'] : [])], escape: '');
        $number = fn (?float $n, int $d = 2) => $n === null ? '' : number_format($n, $d, '.', '');
        foreach ($rows as $r) {
            $name = preg_match('/^[\s]*[=+\-@]|^[\t\r]/u', $r['name']) ? "'".$r['name'] : $r['name'];
            fputcsv($handle, [$name, $number($r['cost']), $number($r['fees']), $number($r['goal']), $number($r['break_even']), $number($r['target']), $number($r['price']), $number($r['profit']), $number($r['margin'], 1), self::STATUSES[$r['status']][0], ...($discount > 0 ? [$number($r['discounted']), $number($r['discounted_profit'])] : [])], escape: '');
        }
        rewind($handle);

        return (string) stream_get_contents($handle);
    }
}

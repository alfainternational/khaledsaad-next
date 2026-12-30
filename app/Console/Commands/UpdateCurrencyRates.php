<?php

namespace App\Console\Commands;

use App\Support\LocalPrice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class UpdateCurrencyRates extends Command
{
    protected $signature = 'platform:update-currency-rates';

    protected $description = 'Fetch the daily exchange rates used to show approximate local prices';

    public function handle(): int
    {
        try {
            $feed = Http::acceptJson()->timeout(20)->get(config('currencies.source'))->throw()->json('usd');
        } catch (Throwable $e) {
            $this->error('Rates not updated: '.$e->getMessage());

            return self::FAILURE;
        }
        $rates = [];
        foreach (config('currencies.list') as $code => $currency) {
            $rate = $feed[strtolower($code)] ?? null;
            if (LocalPrice::plausible($code, $rate)) {
                $rates[$code] = (float) $rate;
            } else {
                $this->warn("{$code}: missing or implausible rate, skipped");
            }
        }
        if ($rates === []) {
            return self::FAILURE;
        }
        Cache::forever(LocalPrice::CACHE_KEY, ['at' => now()->timestamp, 'rates' => $rates]);
        $this->info(count($rates).' rates stored.');

        return self::SUCCESS;
    }
}

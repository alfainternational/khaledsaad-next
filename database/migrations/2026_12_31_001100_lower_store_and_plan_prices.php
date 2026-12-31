<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Easier first purchase: about a quarter of the opening prices. A price someone has edited since is left alone. */
return new class extends Migration
{
    /** slug => [old, new], in cents */
    private const PRODUCTS = [
        'sales-page-review' => [3900, 900], 'pricing-review' => [4500, 1200], 'marketing-plan-30-days' => [6900, 1700],
        'automate-one-task' => [7900, 1900], 'pricing-profit-kit' => [1500, 400], 'freelancer-client-kit' => [1900, 500],
    ];

    private const PRO = [1300, 300];

    public function up(): void
    {
        $this->move(0, 1);
    }

    public function down(): void
    {
        $this->move(1, 0);
    }

    private function move(int $from, int $to): void
    {
        foreach (self::PRODUCTS as $slug => $prices) {
            DB::table('store_products')->where('slug', $slug)->where('price', $prices[$from])->update(['price' => $prices[$to], 'updated_at' => now()]);
        }
        DB::table('plans')->where('slug', 'pro')->where('price', self::PRO[$from])->update(['price' => self::PRO[$to], 'updated_at' => now()]);
    }
};

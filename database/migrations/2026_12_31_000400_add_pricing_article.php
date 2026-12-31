<?php

use App\Domain\Content\Models\ContentCategory;
use App\Domain\Content\Models\ContentItem;
use Database\Seeders\PricingArticleSeeder;
use Illuminate\Database\Migrations\Migration;

/** Publishes the product pricing guide on a site that is already seeded; a fresh database gets it from DatabaseSeeder. */
return new class extends Migration
{
    public function up(): void
    {
        if (ContentCategory::query()->where('slug', 'strategy')->exists()) {
            (new PricingArticleSeeder)->run();
        }
    }

    public function down(): void
    {
        ContentItem::query()->where('slug', 'how-to-price-your-product')->delete();
    }
};

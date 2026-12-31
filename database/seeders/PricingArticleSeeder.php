<?php

namespace Database\Seeders;

use App\Domain\Content\Models\ContentCategory;
use App\Domain\Content\Models\ContentItem;
use App\Domain\Content\Models\Tag;
use App\Domain\Lab\Models\Tool;
use App\Support\FrontMatter;
use App\Support\Markdown;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/** Adds the product pricing guide once. An existing item with the same slug is left alone, so editor changes survive. */
class PricingArticleSeeder extends Seeder
{
    public function run(): void
    {
        [$attrs, $body] = FrontMatter::parse(File::get(database_path('content/additions/how-to-price-your-product.md')));
        if (ContentItem::query()->where('slug', $attrs['slug'])->exists()) {
            return;
        }
        $words = Markdown::wordCount($body);
        $item = ContentItem::query()->create([
            'slug' => $attrs['slug'], 'type' => 'guide', 'section' => 'articles', 'eyebrow' => 'دليل',
            'title' => $attrs['title'], 'excerpt' => $attrs['excerpt'], 'tldr' => $attrs['tldr'], 'body' => $body,
            'author_name' => 'فريق أثر', 'topic' => 'التسعير',
            'category_id' => ContentCategory::query()->where('slug', $attrs['category'])->value('id'),
            'related_tool_id' => Tool::query()->where('slug', $attrs['tool'])->value('id'),
            'source_mode' => 'original', 'reading_minutes' => max(3, (int) ceil($words / 180)),
            'meta' => ['word_count' => $words, 'topic_slug' => $attrs['topic']], 'faq' => $attrs['faq'],
            'status' => 'published', 'published_at' => now(), 'translation_stage' => 'published',
        ]);
        $item->tags()->sync(Tag::query()->whereIn('slug', $attrs['tags'])->pluck('id'));
        foreach ($attrs['sources'] as $source) {
            $item->sources()->create(['publisher' => $source['publisher'], 'title' => $source['title'], 'url' => $source['url'], 'language' => $source['language']]);
        }
    }
}

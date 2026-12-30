<?php

namespace App\Console\Commands;

use App\Domain\Store\Models\StoreProduct;
use App\Domain\Store\Models\StoreProductFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Add the catalog's products and their files. It only ever adds: a product that already exists keeps the price,
 * text and status set in the admin panel, and a file that is already attached is left alone.
 */
class SyncStoreCatalog extends Command
{
    protected $signature = 'platform:store-sync {--publish : Publish the products this run creates}';

    protected $description = 'Create missing store products from database/store-catalog.php as drafts';

    public function handle(): int
    {
        $disk = Storage::disk(StoreProductFile::DISK);
        $failed = false;
        foreach (require database_path('store-catalog.php') as $item) {
            $sources = $item['type'] === 'pack' ? $disk->files('store-packs/'.$item['slug']) : [];
            if ($item['type'] === 'pack' && $sources === []) {
                $this->error("{$item['slug']}: no files in ".$disk->path('store-packs/'.$item['slug']).' — skipped');
                $failed = true;

                continue;
            }
            $product = StoreProduct::query()->firstOrCreate(['slug' => $item['slug']], $item + ['currency' => 'USD', 'status' => 'draft']);
            if ($product->translations === null && isset($item['translations'])) {
                $product->update(['translations' => $item['translations']]);
            }
            foreach ($sources as $source) {
                $name = StoreProductFile::safeName(basename($source));
                if ($product->files()->where('name', $name)->exists()) {
                    continue;
                }
                $path = 'store/'.$product->id.'/'.hash('sha256', $name).'.'.File::extension($name);
                $disk->copy($source, $path);
                $product->files()->create(['name' => $name, 'path' => $path, 'mime' => $disk->mimeType($path) ?: 'application/octet-stream', 'bytes' => $disk->size($path)]);
            }
            if ($product->wasRecentlyCreated && $this->option('publish')) {
                $product->update(['status' => 'published', 'published_at' => now()]);
            }
            $this->line("{$item['slug']}: ".($product->wasRecentlyCreated ? 'created' : 'already exists').", {$product->status}, {$product->files()->count()} files");
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}

<?php

use App\Domain\Lab\Models\Tool;
use App\Domain\Lab\Services\LabCatalog;
use Illuminate\Database\Migrations\Migration;

/** Adds the one new calculator to a site that is already seeded; a fresh database gets it from LabSeeder. */
return new class extends Migration
{
    public function up(): void
    {
        if (Tool::query()->where('kind', 'calculator')->doesntExist()) {
            return;
        }
        $tool = collect(LabCatalog::tools())->firstWhere('slug', 'product-price');
        Tool::query()->updateOrCreate(['slug' => $tool['slug']], array_diff_key($tool, ['slug' => 1]));
    }

    public function down(): void
    {
        Tool::query()->where('slug', 'product-price')->delete();
    }
};

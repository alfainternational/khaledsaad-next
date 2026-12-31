<?php

use App\Domain\Lab\Models\Tool;
use App\Domain\Lab\Services\LabCatalog;
use Illuminate\Database\Migrations\Migration;

/** Adds three calculators to a site that is already seeded; a fresh database gets them from LabSeeder. */
return new class extends Migration
{
    private const SLUGS = ['discount-impact', 'monthly-break-even', 'freelance-rate'];

    public function up(): void
    {
        if (Tool::query()->where('kind', 'calculator')->doesntExist()) {
            return;
        }
        foreach (collect(LabCatalog::tools())->whereIn('slug', self::SLUGS) as $tool) {
            Tool::query()->updateOrCreate(['slug' => $tool['slug']], array_diff_key($tool, ['slug' => 1]));
        }
    }

    public function down(): void
    {
        Tool::query()->whereIn('slug', self::SLUGS)->delete();
    }
};

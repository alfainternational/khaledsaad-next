<?php

namespace Tests;

use App\Support\Web\UrlGuard;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    /** @var array<string, array<string, list<array<string, mixed>>>> rows the full seeder wrote, by the state it started from */
    private static array $seeded = [];

    /**
     * The full seeder takes seconds and most classes run it before every test. It runs for real once per process; after
     * that the same rows are copied back, ids included. Any other seeder, or a database that is not in the same starting
     * state (rows already added, clock moved), still runs the seeder itself.
     */
    public function seed($class = DatabaseSeeder::class)
    {
        if ($class !== DatabaseSeeder::class || DB::getDriverName() !== 'sqlite' || Carbon::hasTestNow()) {
            return parent::seed($class);
        }
        $tables = array_values(array_diff(Schema::getTableListing(schemaQualified: false), ['migrations']));
        $rows = fn () => collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->get()->map(fn ($row) => (array) $row)->all()])->all();
        $before = $rows();
        $key = md5(json_encode(array_map('count', $before)));
        if (! isset(self::$seeded[$key])) {
            parent::seed($class);
            self::$seeded[$key] = $rows();

            return $this;
        }
        Schema::withoutForeignKeyConstraints(function () use ($before, $key) {
            DB::statement('PRAGMA defer_foreign_keys = ON'); // inside the test's transaction the switch above has no effect
            foreach (array_filter($before) as $table => $_) {
                DB::table($table)->delete();
            }
            foreach (array_filter(self::$seeded[$key]) as $table => $list) {
                foreach (array_chunk($list, max(1, intdiv(900, count($list[0])))) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
            }
        });

        return $this;
    }

    /**
     * UrlGuard's DNS stub is static, so a test that sets it and does not clear it changes how every test after it in
     * the process behaves. AdminMagazineTest set one inside a test method and never reset it, which meant the next
     * method in that class passed because of a side effect of the previous one — and any class that cleared the stub
     * in its own tearDown handed the one after it a guard that would do real DNS.
     *
     * Clearing it here makes the order of the suite stop mattering, which is the only state a suite can be trusted in.
     */
    protected function tearDown(): void
    {
        UrlGuard::resolveUsing(null);

        parent::tearDown();
    }
}

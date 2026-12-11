<?php

/**
 * Shows why the N+1 fix matters: query count / time for rendering a product list with the
 * category name, lazy (original code) vs eager-loaded (fixed code), for growing page sizes.
 * Usage: php scripts/scalability.php   (needs the seeded database)
 */

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Model::preventLazyLoading(false);

$queries = 0;
DB::listen(function () use (&$queries) { $queries++; });

function measure(callable $fn, int &$queries): array
{
    $fn(); // warm-up
    $times = [];
    for ($i = 0; $i < 15; $i++) {
        $queries = 0;
        $t = hrtime(true);
        $fn();
        $times[] = (hrtime(true) - $t) / 1e6;
    }
    sort($times);

    return [$queries, round($times[7], 2)];
}

printf("%-10s | %-26s | %-26s\n", 'page size', 'BEFORE (lazy) q / ms', 'AFTER (eager) q / ms');
$rows = [];
foreach ([3, 25, 100, 500, 1000] as $size) {
    $lazy = fn () => Product::query()->limit($size)->get()->each(fn ($p) => $p->category->category_name);
    $eager = fn () => Product::with('category')->limit($size)->get()->each(fn ($p) => $p->category->category_name);
    [$qb, $tb] = measure($lazy, $queries);
    [$qa, $ta] = measure($eager, $queries);
    $rows[] = compact('size', 'qb', 'tb', 'qa', 'ta');
    printf("%-10d | %-4d q  %9.2f ms      | %-4d q  %9.2f ms\n", $size, $qb, $tb, $qa, $ta);
}
file_put_contents(__DIR__ . '/../docs/benchmarks/scalability.json', json_encode($rows, JSON_PRETTY_PRINT) . "\n");

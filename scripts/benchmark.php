<?php

/**
 * Local benchmark. Boots the app in-process and sends requests through the HTTP kernel,
 * recording DB query count, median response time (ms) and peak memory (MB) per endpoint.
 *
 * Usage:  php scripts/benchmark.php <label>      e.g. before | after
 * Needs a seeded database:  php artisan migrate:fresh --seed
 */

use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$kernel = $app->make(Kernel::class);

$label = $argv[1] ?? 'run';
$runs = 20;
$admin = User::where('email', 'admin@example.com')->firstOrFail();

// [uri, as admin?]
$endpoints = [
    ['/shops', false],
    ['/shops?page=7', false],
    ['/shops/1', false],
    ['/Search?search=a', false],
    ['/Categories', false],
    ['/Categories/1/products', false],
    ['/products', true],
    ['/products/create', true],
    ['/dashboard/categories', true],
];

$queries = 0;
DB::listen(function () use (&$queries) { $queries++; });

$results = [];
foreach ($endpoints as [$uri, $asAdmin]) {
    $times = []; $peak = 0; $q = 0; $status = null;
    for ($i = 0; $i < $runs + 2; $i++) {               // first 2 = warm-up
        $asAdmin ? Auth::login($admin) : Auth::logout();
        $queries = 0;
        gc_collect_cycles();
        memory_reset_peak_usage();
        $base = memory_get_usage();
        $t = hrtime(true);
        $response = $kernel->handle($request = Request::create($uri, 'GET'));
        $ms = (hrtime(true) - $t) / 1e6;
        $mem = memory_get_peak_usage() - $base;
        $kernel->terminate($request, $response);
        if ($i < 2) continue;
        $times[] = $ms; $peak = max($peak, $mem); $q = $queries; $status = $response->getStatusCode();
    }
    sort($times);
    $results[$uri] = [
        'status' => $status,
        'queries' => $q,
        'median_ms' => round($times[intdiv(count($times), 2)], 2),
        'peak_mem_mb' => round($peak / 1048576, 2),
    ];
}

file_put_contents(__DIR__ . "/../docs/benchmarks/$label.json", json_encode(
    ['label' => $label, 'runs' => $runs, 'php' => PHP_VERSION, 'products' => DB::table('products')->count(), 'results' => $results],
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
) . "\n");

foreach ($results as $uri => $r) {
    printf("%-26s status=%d queries=%-3d median=%7.2f ms  peak_mem=%5.2f MB\n", $uri, $r['status'], $r['queries'], $r['median_ms'], $r['peak_mem_mb']);
}

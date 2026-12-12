<?php

/**
 * Peak memory of storing an uploaded file: original code (Storage::put(file_get_contents())) vs fixed code
 * (Storage::putFileAs() which streams). Usage: php scripts/upload_memory.php [size_mb]
 */

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Storage::fake('local');

$mb = (int) ($argv[1] ?? 8);
$mode = $argv[2] ?? null;

if ($mode) {   // child process: one measurement in a fresh PHP process
    $tmp = tempnam(sys_get_temp_dir(), 'img');
    file_put_contents($tmp, random_bytes($mb * 1048576));
    $file = new UploadedFile($tmp, 'big.jpg', 'image/jpeg', null, true);
    $before = memory_get_usage();
    memory_reset_peak_usage();
    if ($mode === 'before') {
        Storage::put('/public/product_images/x.jpg', file_get_contents($file));
    } else {
        Storage::putFileAs('public/product_images', $file, 'x.jpg');
    }
    echo round((memory_get_peak_usage() - $before) / 1048576, 2);
    unlink($tmp);
    exit;
}

foreach ([2, 8, 32] as $size) {
    $b = shell_exec(PHP_BINARY . ' ' . escapeshellarg(__FILE__) . " $size before");
    $a = shell_exec(PHP_BINARY . ' ' . escapeshellarg(__FILE__) . " $size after");
    printf("file %2d MB | BEFORE peak +%6s MB | AFTER peak +%6s MB\n", $size, trim($b), trim($a));
}

<?php

declare(strict_types=1);

// Prints every migration in order as one SQL script (for phpMyAdmin).
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}
$files = glob(__DIR__ . '/../migrations/*.sql') ?: [];
sort($files, SORT_STRING);
foreach ($files as $file) {
    echo '-- ' . basename($file) . "\n" . file_get_contents($file) . "\n";
}

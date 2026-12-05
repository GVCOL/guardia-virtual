<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Db/Migrator.php';

use Guardia\Api\Db\Migrator;

// Prints every migration in order plus the schema_migrations bookkeeping,
// as one SQL script for phpMyAdmin. After importing it, Migrator::run applies 0.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}
$files = glob(__DIR__ . '/../migrations/*.sql') ?: [];
sort($files, SORT_STRING);
$bookkeeping = [];
foreach ($files as $file) {
    $sql = (string) file_get_contents($file);
    echo '-- ' . basename($file) . "\n" . rtrim($sql) . (str_ends_with(rtrim($sql), ';') ? '' : ';') . "\n\n";
    $bookkeeping[] = sprintf(
        "INSERT INTO schema_migrations (filename, checksum, applied_at) VALUES ('%s', '%s', UTC_TIMESTAMP());",
        basename($file),
        hash('sha256', $sql)
    );
}
echo "-- schema_migrations bookkeeping\n" . Migrator::SCHEMA_DDL . ";\n" . implode("\n", $bookkeeping) . "\n";

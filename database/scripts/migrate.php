<?php

require_once __DIR__ . '/../../bootstrap.php';

use App\Core\Migrator;

try {
    $n = Migrator::run(static function (string $m): void { echo $m . "\n"; });
} catch (\Throwable $e) {
    echo 'Error:     ' . $e->getMessage() . "\n";
    exit(1);
}
echo $n === 0
    ? "Nothing to migrate. All files found in migrations already exist in migrations table.\n"
    : "Successfully migrated $n files.\n";
if (defined('STORAGE_PATH')) {
    $files = Migrator::files();
    if ($files) {
        @mkdir(STORAGE_PATH . '/security', 0775, true);
        @file_put_contents(STORAGE_PATH . '/security/schema_version.txt', count($files) . '|' . basename(end($files)));
    }
}

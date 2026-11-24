<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/app/bootstrap.php';

use App\Services\BackupService;

try {
    $service = new BackupService();
    $result = $service->createBackup(null, 'scheduled', 'Automated Windows Task Scheduler backup');
    fwrite(STDOUT, sprintf(
        "Backup created: %s (%d bytes, sha256=%s)\n",
        $result['filename'],
        $result['file_size'],
        $result['checksum_sha256']
    ));
    exit(0);
} catch (Throwable $e) {
    app_log('error', 'Scheduled backup failed', ['error' => $e->getMessage()]);
    fwrite(STDERR, 'Scheduled backup failed: ' . $e->getMessage() . "\n");
    exit(1);
}

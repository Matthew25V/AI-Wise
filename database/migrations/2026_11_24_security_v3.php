<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Run from CLI only.\n");
    exit(1);
}

define('BASE_PATH', dirname(__DIR__, 2));
require_once BASE_PATH . '/app/bootstrap.php';

$pdo = db();

$pdo->exec("
CREATE TABLE IF NOT EXISTS `rate_limits` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rate_key` VARCHAR(160) NOT NULL,
  `bucket_type` VARCHAR(50) NOT NULL,
  `hits` INT UNSIGNED NOT NULL DEFAULT 1,
  `window_start` INT UNSIGNED NOT NULL,
  `blocked_until` INT UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rate_key` (`rate_key`),
  KEY `idx_rate_window` (`window_start`, `blocked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$ensureIndex = static function (PDO $pdo, string $table, string $indexName, string $columnsSql): void {
    $chk = $pdo->prepare("SHOW INDEX FROM `$table` WHERE Key_name = ?");
    $chk->execute([$indexName]);
    if (!$chk->fetch()) {
        $pdo->exec("ALTER TABLE `$table` ADD INDEX `$indexName` ($columnsSql)");
    }
};

$ensureIndex($pdo, 'activity_submissions', 'idx_sub_student_activity_ver', '`student_id`, `activity_id`, `version_number`');
$ensureIndex($pdo, 'assessment_attempts', 'idx_attempts_student_status', '`student_id`, `status`, `assessment_id`');

$rlIdx = $pdo->query("SHOW INDEX FROM `rate_limits` WHERE Key_name = 'idx_rate_window'")->fetchAll();
if (count($rlIdx) < 2) {
    if ($rlIdx !== []) {
        $pdo->exec('ALTER TABLE `rate_limits` DROP INDEX `idx_rate_window`');
    }
    $pdo->exec('ALTER TABLE `rate_limits` ADD INDEX `idx_rate_window` (`window_start`, `blocked_until`)');
}

fwrite(STDOUT, "Migration 2026_11_24_security_v3 applied successfully.\n");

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
CREATE TABLE IF NOT EXISTS `student_surveys` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `survey_type` ENUM('pre', 'post') NOT NULL,
  `usage_frequency` VARCHAR(60) NOT NULL,
  `common_tools_json` TEXT NOT NULL,
  `academic_purposes_json` TEXT NOT NULL,
  `general_average_range` VARCHAR(60) NOT NULL,
  `behavioral_score` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
  `cognitive_score` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
  `emotional_score` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
  `literacy_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `responses_json` LONGTEXT NOT NULL,
  `submitted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_survey_type` (`student_id`, `survey_type`),
  KEY `idx_student_surveys_type` (`survey_type`),
  CONSTRAINT `fk_student_surveys_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$pdo->exec("
CREATE TABLE IF NOT EXISTS `student_lesson_notes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `lesson_id` INT UNSIGNED NOT NULL,
  `is_bookmarked` TINYINT(1) NOT NULL DEFAULT 0,
  `note_text` TEXT NULL DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_lesson_note` (`student_id`, `lesson_id`),
  CONSTRAINT `fk_lesson_notes_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lesson_notes_lesson` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$pdo->exec("
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `actor_id` INT UNSIGNED NULL DEFAULT NULL,
  `action_type` VARCHAR(80) NOT NULL,
  `target_summary` VARCHAR(255) NOT NULL,
  `details_json` TEXT NULL DEFAULT NULL,
  `ip_address` VARCHAR(45) NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_action_created` (`action_type`, `created_at`),
  CONSTRAINT `fk_audit_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$colExists = $pdo->query("SHOW COLUMNS FROM `activity_reviews` LIKE 'rubric_json'")->fetch();
if (!$colExists) {
    $pdo->exec("ALTER TABLE `activity_reviews` ADD COLUMN `rubric_json` TEXT NULL DEFAULT NULL AFTER `decision`");
}

fwrite(STDOUT, "Migration 2026_11_23_upgrade_v2 applied successfully.\n");

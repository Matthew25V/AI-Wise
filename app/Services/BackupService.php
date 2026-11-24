<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Handles secure manual/scheduled MySQL/MariaDB backups and validated database recovery.
 * Stores SQL dump files exclusively in PRIVATE_STORAGE_PATH/backups outside public/.
 */
class BackupService
{
    public function getBackupsRoot(): string
    {
        $root = rtrim((string) app_config('app', 'private_storage_path'), '\\/');
        $dir = $root . DIRECTORY_SEPARATOR . 'backups';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        return $dir;
    }

    public function listBackups(): array
    {
        return db()->query(
            "SELECT br.*, cu.full_name AS created_by_name, ru.full_name AS restored_by_name
             FROM backup_records br
             LEFT JOIN users cu ON cu.id = br.created_by
             LEFT JOIN users ru ON ru.id = br.restored_by
             ORDER BY br.created_at DESC, br.id DESC"
        )->fetchAll();
    }

    /**
     * Create a new SQL backup file in private storage and log metadata in backup_records.
     *
     * @return array{id: int, filename: string, file_size: int, checksum_sha256: string}
     */
    public function createBackup(?int $userId, string $backupType = 'manual', ?string $notes = null): array
    {
        if (!in_array($backupType, ['manual', 'scheduled', 'pre_restore'], true)) {
            $backupType = 'manual';
        }

        $dir = $this->getBackupsRoot();
        $filename = 'aiwise_backup_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.sql';
        $destPath = $dir . DIRECTORY_SEPARATOR . $filename;

        $dbCfg = app_config('database');
        $dumped = $this->dumpViaMysqldump($dbCfg, $destPath);
        if (!$dumped) {
            $this->dumpViaPdo($dbCfg['database'], $destPath);
        }

        if (!is_file($destPath) || filesize($destPath) < 100) {
            @unlink($destPath);
            throw new RuntimeException('Generated backup file was empty or missing.');
        }

        $size = (int) filesize($destPath);
        $checksum = (string) hash_file('sha256', $destPath);

        $ins = db()->prepare(
            'INSERT INTO backup_records (filename, backup_type, file_size, checksum_sha256, created_by, notes)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $filename,
            $backupType,
            $size,
            $checksum,
            $userId,
            $notes !== null && trim($notes) !== '' ? mb_substr(trim($notes), 0, 250) : null,
        ]);

        return [
            'id' => (int) db()->lastInsertId(),
            'filename' => $filename,
            'file_size' => $size,
            'checksum_sha256' => $checksum,
        ];
    }

    public function getBackupRecord(int $backupId): ?array
    {
        $stmt = db()->prepare('SELECT * FROM backup_records WHERE id = ? LIMIT 1');
        $stmt->execute([$backupId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function resolveSafeBackupPath(string $filename): ?string
    {
        if (!preg_match('/^[a-zA-Z0-9._-]+\.sql$/', $filename)) {
            return null;
        }
        $rootReal = realpath($this->getBackupsRoot());
        if ($rootReal === false) {
            return null;
        }
        $realFile = realpath($rootReal . DIRECTORY_SEPARATOR . $filename);
        if ($realFile === false || !str_starts_with($realFile, $rootReal . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return $realFile;
    }

    /**
     * Validate integrity and SQL header of a stored backup file before restoration.
     *
     * @return array{ok: bool, error?: string, record?: array, path?: string}
     */
    public function validateBackup(int $backupId): array
    {
        $record = $this->getBackupRecord($backupId);
        if (!$record) {
            return ['ok' => false, 'error' => 'Backup metadata record not found.'];
        }

        $path = $this->resolveSafeBackupPath((string) $record['filename']);
        if ($path === null || !is_file($path)) {
            return ['ok' => false, 'error' => 'Backup SQL file is missing from private storage.'];
        }

        $actualHash = (string) hash_file('sha256', $path);
        if (!hash_equals((string) $record['checksum_sha256'], $actualHash)) {
            return ['ok' => false, 'error' => 'Backup checksum mismatch! File integrity check failed.'];
        }

        $head = (string) file_get_contents($path, false, null, 0, 4096);
        if (stripos($head, 'CREATE TABLE') === false && stripos($head, 'SET ') === false && stripos($head, '-- ') === false) {
            return ['ok' => false, 'error' => 'The selected file does not appear to be a valid SQL backup.'];
        }

        return ['ok' => true, 'record' => $record, 'path' => $path];
    }

    /**
     * Restore a validated backup into the configured database (or a safe test database override).
     *
     * @return array{ok: bool, error?: string, target_db?: string, pre_restore_backup?: string}
     */
    public function restoreBackup(int $backupId, int $adminId, ?string $targetDbOverride = null): array
    {
        $validation = $this->validateBackup($backupId);
        if (!$validation['ok']) {
            return ['ok' => false, 'error' => $validation['error']];
        }

        $dbCfg = app_config('database');
        $targetDb = $targetDbOverride !== null && $targetDbOverride !== ''
            ? trim($targetDbOverride)
            : (string) $dbCfg['database'];

        if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/', $targetDb)) {
            return ['ok' => false, 'error' => 'Invalid target database name.'];
        }

        $preRestoreName = null;
        if ($targetDb === $dbCfg['database']) {
            try {
                $pre = $this->createBackup($adminId, 'pre_restore', 'Automatic safety backup prior to restoring #' . $backupId);
                $preRestoreName = $pre['filename'];
            } catch (Throwable $e) {
                return ['ok' => false, 'error' => 'Pre-restore safety backup failed: ' . $e->getMessage()];
            }
        }

        $sqlPath = $validation['path'];
        $restored = $this->restoreViaMysqlCli($dbCfg, $targetDb, $sqlPath);
        if (!$restored) {
            try {
                $this->restoreViaPdo($dbCfg, $targetDb, $sqlPath);
            } catch (Throwable $e) {
                app_log('error', 'Database restoration failed', ['error' => $e->getMessage()]);
                return ['ok' => false, 'error' => 'Restoration failed: ' . $e->getMessage()];
            }
        }

        // Update restoration timestamp in primary database record if applicable
        try {
            $upd = db()->prepare('UPDATE backup_records SET restored_at = NOW(), restored_by = ? WHERE id = ?');
            $upd->execute([$adminId, $backupId]);
        } catch (Throwable $e) {
            // Non-fatal if record id predates restored snapshot
        }

        return [
            'ok' => true,
            'target_db' => $targetDb,
            'pre_restore_backup' => $preRestoreName,
        ];
    }

    public function streamBackupDownload(int $backupId): never
    {
        $validation = $this->validateBackup($backupId);
        if (!$validation['ok']) {
            abort_error(404, $validation['error'] ?? 'Backup file unavailable.');
        }

        $path = $validation['path'];
        $filename = $validation['record']['filename'];

        header('X-Content-Type-Options: nosniff');
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, no-store, max-age=0');

        readfile($path);
        exit;
    }

    private function dumpViaMysqldump(array $dbCfg, string $destPath): bool
    {
        $bin = (string) app_config('app', 'mysqldump_path', '');
        if ($bin === '' || !is_file($bin)) {
            return false;
        }

        $cnfPath = $this->writeTempCnf($dbCfg);
        if ($cnfPath === null) {
            return false;
        }

        try {
            $cmd = sprintf(
                '"%s" --defaults-extra-file="%s" --single-transaction --routines --triggers --skip-comments --default-character-set=utf8mb4 --result-file="%s" "%s" 2>&1',
                $bin,
                $cnfPath,
                $destPath,
                $dbCfg['database']
            );
            $output = [];
            $exitCode = 1;
            @exec($cmd, $output, $exitCode);
            return $exitCode === 0 && is_file($destPath) && filesize($destPath) > 100;
        } finally {
            @unlink($cnfPath);
        }
    }

    private function dumpViaPdo(string $databaseName, string $destPath): void
    {
        $pdo = db();
        $fh = fopen($destPath, 'wb');
        if ($fh === false) {
            throw new RuntimeException('Cannot write SQL backup file.');
        }

        try {
            fwrite($fh, "-- AIWise PDO SQL Backup\n");
            fwrite($fh, "-- Database: `{$databaseName}`\n");
            fwrite($fh, "-- Generated: " . date('Y-m-d H:i:s') . "\n\n");
            fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

            $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM);
            foreach ($tables as $tRow) {
                $table = $tRow[0];
                $createRow = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
                $createSql = $createRow[1] ?? '';

                fwrite($fh, "DROP TABLE IF EXISTS `$table`;\n");
                fwrite($fh, $createSql . ";\n\n");

                $rowsStmt = $pdo->query("SELECT * FROM `$table`");
                while ($row = $rowsStmt->fetch(PDO::FETCH_ASSOC)) {
                    $cols = array_map(static fn (string $c): string => "`$c`", array_keys($row));
                    $vals = [];
                    foreach ($row as $val) {
                        if ($val === null) {
                            $vals[] = 'NULL';
                        } elseif (is_int($val) || is_float($val)) {
                            $vals[] = (string) $val;
                        } else {
                            $vals[] = $pdo->quote((string) $val);
                        }
                    }
                    fwrite($fh, "INSERT INTO `$table` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n");
                }
                fwrite($fh, "\n");
            }

            fwrite($fh, "SET FOREIGN_KEY_CHECKS = 1;\n");
        } finally {
            fclose($fh);
        }
    }

    private function restoreViaMysqlCli(array $dbCfg, string $targetDb, string $sqlPath): bool
    {
        $bin = (string) app_config('app', 'mysql_bin_path', '');
        if ($bin === '' || !is_file($bin)) {
            return false;
        }

        $cnfPath = $this->writeTempCnf($dbCfg);
        if ($cnfPath === null) {
            return false;
        }

        try {
            // Ensure target database exists if restoring to a test database
            $createCmd = sprintf(
                '"%s" --defaults-extra-file="%s" -e "CREATE DATABASE IF NOT EXISTS \`%s\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" 2>&1',
                $bin,
                $cnfPath,
                $targetDb
            );
            $out1 = [];
            $code1 = 1;
            @exec($createCmd, $out1, $code1);
            if ($code1 !== 0) {
                return false;
            }

            $restoreCmd = sprintf(
                '"%s" --defaults-extra-file="%s" --default-character-set=utf8mb4 "%s" < "%s" 2>&1',
                $bin,
                $cnfPath,
                $targetDb,
                $sqlPath
            );
            $out2 = [];
            $code2 = 1;
            @exec($restoreCmd, $out2, $code2);
            return $code2 === 0;
        } finally {
            @unlink($cnfPath);
        }
    }

    private function restoreViaPdo(array $dbCfg, string $targetDb, string $sqlPath): void
    {
        $dsn = sprintf('mysql:host=%s;port=%d;charset=%s', $dbCfg['host'], $dbCfg['port'], $dbCfg['charset']);
        $pdo = new PDO($dsn, $dbCfg['username'], $dbCfg['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$targetDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$targetDb`");

        $sql = (string) file_get_contents($sqlPath);
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        // Split statements cleanly honoring quotes
        $statements = $this->splitSqlStatements($sql);
        foreach ($statements as $stmt) {
            $trimmed = trim($stmt);
            if ($trimmed !== '') {
                $pdo->exec($trimmed);
            }
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    private function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $inSingle = false;
        $inDouble = false;
        $len = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            if (!$inSingle && !$inDouble && $ch === '-' && ($sql[$i + 1] ?? '') === '-') {
                $nl = strpos($sql, "\n", $i);
                if ($nl === false) {
                    break;
                }
                $i = $nl;
                continue;
            }
            if (!$inSingle && !$inDouble && $ch === '/' && ($sql[$i + 1] ?? '') === '*') {
                $end = strpos($sql, '*/', $i + 2);
                if ($end === false) {
                    break;
                }
                $i = $end + 1;
                continue;
            }
            if ($ch === "'" && !$inDouble && ($sql[$i - 1] ?? '') !== '\\') {
                $inSingle = !$inSingle;
            } elseif ($ch === '"' && !$inSingle && ($sql[$i - 1] ?? '') !== '\\') {
                $inDouble = !$inDouble;
            } elseif ($ch === ';' && !$inSingle && !$inDouble) {
                $statements[] = $current;
                $current = '';
                continue;
            }
            $current .= $ch;
        }
        if (trim($current) !== '') {
            $statements[] = $current;
        }
        return $statements;
    }

    private function writeTempCnf(array $dbCfg): ?string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'aiw_');
        if ($tmp === false) {
            return null;
        }
        $content = "[client]\n"
            . 'host=' . $dbCfg['host'] . "\n"
            . 'port=' . (int) $dbCfg['port'] . "\n"
            . 'user=' . $dbCfg['username'] . "\n"
            . 'password="' . str_replace('"', '\\"', (string) $dbCfg['password']) . "\"\n";
        if (file_put_contents($tmp, $content) === false) {
            @unlink($tmp);
            return null;
        }
        return $tmp;
    }
}

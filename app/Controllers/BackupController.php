<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\BackupService;
use Throwable;

/**
 * Handles administrator manual SQL backups, private download, and validated recovery.
 */
class BackupController
{
    public function index(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $service = new BackupService();
        $backups = $service->listBackups();

        view('admin/backups', [
            'pageTitle' => 'Database Backup & Recovery',
            'backups' => $backups,
            'backupsRoot' => $service->getBackupsRoot(),
            'projectRoot' => BASE_PATH,
        ], 'dashboard');
    }

    public function create(): void
    {
        $admin = AuthMiddleware::requireRole(['admin']);
        $notes = (string) ($_POST['notes'] ?? 'Manual administrator backup');
        $service = new BackupService();

        try {
            $res = $service->createBackup((int) $admin['id'], 'manual', $notes);
            \App\Services\AuditService::log((int) $admin['id'], 'backup_created', 'Created SQL backup ' . $res['filename'], [
                'filename' => $res['filename'],
                'file_size' => $res['file_size'],
            ]);
            flash('success', 'SQL backup created: ' . $res['filename'] . ' (' . number_format($res['file_size'] / 1024, 1) . ' KB).');
        } catch (Throwable $e) {
            flash('danger', 'Backup failed: ' . $e->getMessage());
        }

        redirect('admin/backups');
    }

    public function download(string $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $service = new BackupService();
        $service->streamBackupDownload((int) $id);
    }

    public function restore(string $id): void
    {
        $admin = AuthMiddleware::requireRole(['admin']);
        $confirmPhrase = trim((string) ($_POST['confirm_phrase'] ?? ''));

        if ($confirmPhrase !== 'RESTORE') {
            flash('danger', 'Restoration cancelled: type RESTORE in uppercase to confirm overwriting the active database.');
            redirect('admin/backups');
        }

        $service = new BackupService();
        $res = $service->restoreBackup((int) $id, (int) $admin['id']);

        if (!$res['ok']) {
            flash('danger', $res['error'] ?? 'Database restoration failed.');
        } else {
            \App\Services\AuditService::log((int) $admin['id'], 'database_restored', 'Restored SQL backup ID #' . $id . ' into ' . $res['target_db'], [
                'backup_id' => (int) $id,
                'target_db' => $res['target_db'],
                'pre_restore_backup' => $res['pre_restore_backup'] ?? null,
            ]);
            flash('success', 'Database restored successfully into ' . $res['target_db'] . '. Safety backup created: ' . ($res['pre_restore_backup'] ?? 'N/A') . '.');
        }

        redirect('admin/backups');
    }
}

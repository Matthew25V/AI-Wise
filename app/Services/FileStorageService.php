<?php

declare(strict_types=1);

namespace App\Services;

use finfo;
use RuntimeException;

/**
 * Manages secure private file uploads and authorized downloads outside the public web root.
 */
class FileStorageService
{
    public const MAX_FILE_SIZE_BYTES = 10485760; // 10 MB
    public const MAX_FILES_PER_SUBMISSION = 3;

    /** @var array<string, string[]> */
    private const ALLOWED_MIME_MAP = [
        'pdf' => ['application/pdf'],
        'txt' => ['text/plain', 'application/octet-stream'],
        'doc' => ['application/msword', 'application/vnd.ms-office', 'application/octet-stream'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/octet-stream',
        ],
    ];

    public function getSubmissionsRoot(): string
    {
        $root = rtrim((string) app_config('app', 'private_storage_path'), '\\/');
        $dir = $root . DIRECTORY_SEPARATOR . 'submissions';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        return $dir;
    }

    /**
     * Normalize $_FILES input into a flat list of non-empty file arrays.
     *
     * @return array<int, array{name: string, type: string, tmp_name: string, error: int, size: int}>
     */
    public function normalizeUploadedFiles(?array $fileBag): array
    {
        if (!$fileBag || !isset($fileBag['name'])) {
            return [];
        }

        $normalized = [];
        if (is_array($fileBag['name'])) {
            $count = count($fileBag['name']);
            for ($i = 0; $i < $count; $i++) {
                $err = (int) ($fileBag['error'][$i] ?? UPLOAD_ERR_NO_FILE);
                if ($err === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $normalized[] = [
                    'name' => (string) ($fileBag['name'][$i] ?? ''),
                    'type' => (string) ($fileBag['type'][$i] ?? ''),
                    'tmp_name' => (string) ($fileBag['tmp_name'][$i] ?? ''),
                    'error' => $err,
                    'size' => (int) ($fileBag['size'][$i] ?? 0),
                ];
            }
        } elseif ((int) ($fileBag['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $normalized[] = [
                'name' => (string) $fileBag['name'],
                'type' => (string) ($fileBag['type'] ?? ''),
                'tmp_name' => (string) ($fileBag['tmp_name'] ?? ''),
                'error' => (int) $fileBag['error'],
                'size' => (int) ($fileBag['size'] ?? 0),
            ];
        }

        return $normalized;
    }

    /**
     * Validate and store uploaded submission files into private storage.
     *
     * @return array{ok: bool, error?: string, stored_files?: array<int, array<string, mixed>>}
     */
    public function validateAndStoreFiles(array $rawFiles, int $existingKeptCount): array
    {
        if (count($rawFiles) + $existingKeptCount > self::MAX_FILES_PER_SUBMISSION) {
            return ['ok' => false, 'error' => 'You may attach a maximum of 3 supporting files per submission.'];
        }

        if ($rawFiles === []) {
            return ['ok' => true, 'stored_files' => []];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $validated = [];

        foreach ($rawFiles as $file) {
            if ($file['error'] !== UPLOAD_ERR_OK) {
                return ['ok' => false, 'error' => 'File upload failed (error code ' . $file['error'] . ').'];
            }

            if ($file['size'] <= 0 || $file['size'] > self::MAX_FILE_SIZE_BYTES) {
                return ['ok' => false, 'error' => 'Each uploaded file must be larger than 0 bytes and at most 10 MB.'];
            }

            $baseName = basename(str_replace('\\', '/', $file['name']));
            $ext = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));

            if (!array_key_exists($ext, self::ALLOWED_MIME_MAP)) {
                return ['ok' => false, 'error' => 'Unsupported file format "' . $ext . '". Only PDF, DOC, DOCX, and TXT files are allowed.'];
            }

            // Reject disguised double extensions such as shell.php.pdf or script.exe.txt? Allow safe dots, reject executable segments.
            if (preg_match('/\.(php\d*|phtml|phar|exe|bat|cmd|ps1|sh|js|vbs|dll)\./i', $baseName)) {
                return ['ok' => false, 'error' => 'Filename contains a disallowed executable extension pattern.'];
            }

            if (!is_uploaded_file($file['tmp_name']) && !is_file($file['tmp_name'])) {
                return ['ok' => false, 'error' => 'Invalid temporary upload source.'];
            }

            $detectedMime = (string) ($finfo->file($file['tmp_name']) ?: 'application/octet-stream');
            if (!in_array($detectedMime, self::ALLOWED_MIME_MAP[$ext], true)) {
                return ['ok' => false, 'error' => 'The file content MIME type (' . $detectedMime . ') does not match the .' . $ext . ' extension.'];
            }

            $headerCheck = $this->validateMagicHeader($file['tmp_name'], $ext);
            if ($headerCheck !== null) {
                return ['ok' => false, 'error' => $headerCheck];
            }

            $validated[] = [
                'original_name' => mb_substr($baseName, 0, 240),
                'tmp_name' => $file['tmp_name'],
                'mime_type' => $detectedMime,
                'file_extension' => $ext,
                'file_size' => (int) filesize($file['tmp_name']),
            ];
        }

        $rootDir = $this->getSubmissionsRoot();
        $stored = [];
        try {
            foreach ($validated as $item) {
                $storedName = bin2hex(random_bytes(16)) . '.' . $item['file_extension'];
                $destPath = $rootDir . DIRECTORY_SEPARATOR . $storedName;

                $moved = is_uploaded_file($item['tmp_name'])
                    ? move_uploaded_file($item['tmp_name'], $destPath)
                    : copy($item['tmp_name'], $destPath);

                if (!$moved) {
                    throw new RuntimeException('Failed to write file to private storage.');
                }

                $stored[] = [
                    'original_name' => $item['original_name'],
                    'stored_name' => $storedName,
                    'mime_type' => $item['mime_type'],
                    'file_extension' => $item['file_extension'],
                    'file_size' => $item['file_size'],
                ];
            }
        } catch (\Throwable $e) {
            foreach ($stored as $s) {
                @unlink($rootDir . DIRECTORY_SEPARATOR . $s['stored_name']);
            }
            app_log('error', 'Private upload storage failure', ['error' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'Unable to save uploaded file securely.'];
        }

        return ['ok' => true, 'stored_files' => $stored];
    }

    private function validateMagicHeader(string $path, string $ext): ?string
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return 'Cannot inspect uploaded file contents.';
        }
        $head = (string) fread($handle, 512);
        fclose($handle);

        if ($ext === 'pdf' && !str_starts_with($head, '%PDF-')) {
            return 'Invalid PDF file signature.';
        }
        if ($ext === 'docx' && !str_starts_with($head, "PK\x03\x04")) {
            return 'Invalid DOCX archive signature.';
        }
        if ($ext === 'doc' && !str_starts_with($head, "\xD0\xCF\x11\xE0")) {
            return 'Invalid DOC binary signature.';
        }
        if ($ext === 'txt') {
            if (str_contains($head, "\x00") || stripos($head, '<?php') !== false) {
                return 'Invalid or potentially unsafe TXT file contents.';
            }
        }
        return null;
    }

    /**
     * Copy an already stored submission file to a fresh randomized filename when creating a resubmission version.
     */
    public function cloneStoredFile(array $fileRow): ?array
    {
        $rootDir = $this->getSubmissionsRoot();
        $sourcePath = $this->resolveSafeFilePath((string) $fileRow['stored_name']);
        if ($sourcePath === null || !is_file($sourcePath)) {
            return null;
        }

        $ext = strtolower((string) $fileRow['file_extension']);
        $newStoredName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = $rootDir . DIRECTORY_SEPARATOR . $newStoredName;

        if (!copy($sourcePath, $destPath)) {
            return null;
        }

        return [
            'original_name' => $fileRow['original_name'],
            'stored_name' => $newStoredName,
            'mime_type' => $fileRow['mime_type'],
            'file_extension' => $ext,
            'file_size' => (int) $fileRow['file_size'],
        ];
    }

    public function resolveSafeFilePath(string $storedName): ?string
    {
        if (!preg_match('/^[a-f0-9]{32}\.[a-z0-9]{2,5}$/i', $storedName)) {
            return null;
        }
        $rootReal = realpath($this->getSubmissionsRoot());
        if ($rootReal === false) {
            return null;
        }
        $candidate = $rootReal . DIRECTORY_SEPARATOR . $storedName;
        $realFile = realpath($candidate);
        if ($realFile === false || !str_starts_with($realFile, $rootReal . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return $realFile;
    }

    public function canDownloadSubmissionFile(array $user, int $fileId): ?array
    {
        $stmt = db()->prepare(
            "SELECT sf.*, sub.student_id, se.section_id AS student_section_id
             FROM submission_files sf
             INNER JOIN activity_submissions sub ON sub.id = sf.submission_id
             LEFT JOIN student_enrollments se ON se.student_id = sub.student_id AND se.status = 'active'
             WHERE sf.id = ?
             LIMIT 1"
        );
        $stmt->execute([$fileId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $role = $user['role'];
        $uid = (int) $user['id'];

        if ($role === 'admin') {
            return $row;
        }

        if ($role === 'student' && (int) $row['student_id'] === $uid) {
            return $row;
        }

        if ($role === 'teacher' && !empty($row['student_section_id'])) {
            $chk = db()->prepare('SELECT 1 FROM teacher_assignments WHERE teacher_id = ? AND section_id = ? LIMIT 1');
            $chk->execute([$uid, (int) $row['student_section_id']]);
            if ($chk->fetchColumn()) {
                return $row;
            }
        }

        return null;
    }

    public function streamSubmissionFile(array $fileRow): never
    {
        $realPath = $this->resolveSafeFilePath((string) $fileRow['stored_name']);
        if ($realPath === null || !is_file($realPath)) {
            abort_error(404, 'The requested attachment file could not be found in private storage.');
        }

        $safeDownloadName = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) $fileRow['original_name']) ?: 'attachment';
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $fileRow['mime_type']);
        header('Content-Length: ' . filesize($realPath));
        header('Content-Disposition: attachment; filename="' . $safeDownloadName . '"');
        header('Cache-Control: private, no-store, max-age=0');

        readfile($realPath);
        exit;
    }
}

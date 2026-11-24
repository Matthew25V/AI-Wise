<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\FileStorageService;

/**
 * Serves protected student submission attachments strictly after authorization verification.
 */
class FileController
{
    public function downloadSubmissionFile(string $id): void
    {
        $user = AuthMiddleware::requireAuth();
        $fileId = (int) $id;
        if ($fileId <= 0) {
            abort_error(404);
        }

        $storage = new FileStorageService();
        $fileRow = $storage->canDownloadSubmissionFile($user, $fileId);
        if ($fileRow === null) {
            abort_error(403, 'You do not have permission to download this private submission file.');
        }

        $storage->streamSubmissionFile($fileRow);
    }
}

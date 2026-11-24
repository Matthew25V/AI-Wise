<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\ProgressService;

/**
 * Displays a student learning module and enforces sequential unlocking on the backend.
 */
class ModuleController
{
    public function show(string $id): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $moduleId = (int) $id;
        if ($moduleId <= 0) {
            abort_error(404);
        }

        $progress = new ProgressService();
        $moduleState = $progress->getModuleStateForStudent((int) $user['id'], $moduleId);
        if ($moduleState === null) {
            abort_error(404, 'Learning module not found.');
        }

        if (!$moduleState['is_unlocked']) {
            abort_error(403, 'Module ' . $moduleState['module_number'] . ' is currently locked. Complete all lessons, practical activity approval, and the 70% final assessment in the previous module first.');
        }

        $resStmt = db()->prepare('SELECT * FROM learning_resources WHERE module_id = ? ORDER BY id ASC');
        $resStmt->execute([$moduleId]);
        $resources = $resStmt->fetchAll();

        view('student/module_show', [
            'pageTitle' => 'Module ' . $moduleState['module_number'] . ': ' . $moduleState['title'],
            'module' => $moduleState,
            'resources' => $resources,
        ], 'dashboard');
    }
}

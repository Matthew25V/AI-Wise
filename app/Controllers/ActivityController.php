<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\ActivityService;
use App\Services\ProgressService;

/**
 * Handles student practical activity viewing, draft saving, file uploads, and resubmissions.
 */
class ActivityController
{
    public function show(string $moduleId): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $mid = (int) $moduleId;
        $progress = new ProgressService();
        $moduleState = $progress->getModuleStateForStudent((int) $user['id'], $mid);

        if (!$moduleState) {
            abort_error(404);
        }
        if (!$moduleState['is_unlocked']) {
            abort_error(403, 'Complete the previous module requirements before accessing this practical activity.');
        }

        $service = new ActivityService();
        $context = $service->getStudentActivityContext((int) $user['id'], $mid);
        if (!$context) {
            abort_error(404, 'No practical activity found for this module.');
        }

        view('student/activity', [
            'pageTitle' => 'Module ' . $moduleState['module_number'] . ' Practical Activity',
            'module' => $moduleState,
            'activityContext' => $context,
        ], 'dashboard');
    }

    public function submit(string $moduleId): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $mid = (int) $moduleId;
        $progress = new ProgressService();
        if (!$progress->canAccessModule((int) $user['id'], $mid)) {
            abort_error(403, 'You cannot submit an activity for a locked module.');
        }

        $service = new ActivityService();
        $context = $service->getStudentActivityContext((int) $user['id'], $mid);
        if (!$context) {
            abort_error(404);
        }

        $action = ($_POST['submit_action'] ?? 'draft') === 'submit' ? 'submit' : 'draft';
        $interactive = is_array($_POST['interactive'] ?? null) ? $_POST['interactive'] : [];
        $written = (string) ($_POST['written_explanation'] ?? '');
        $reflection = (string) ($_POST['reflection_response'] ?? '');
        $removeIds = is_array($_POST['remove_file_ids'] ?? null) ? $_POST['remove_file_ids'] : [];

        $res = $service->saveOrSubmit(
            (int) $user['id'],
            (int) $context['activity']['id'],
            $action,
            $interactive,
            $written,
            $reflection,
            $_FILES['attachments'] ?? null,
            $removeIds
        );

        if (!$res['ok']) {
            flash('danger', $res['error'] ?? 'Could not save activity.');
        } elseif ($res['status'] === 'submitted') {
            flash('success', 'Practical activity (Version ' . $res['version_number'] . ') submitted for teacher review!');
        } else {
            flash('info', 'Practical activity draft saved.');
        }

        redirect('student/modules/' . $mid . '/activity');
    }
}

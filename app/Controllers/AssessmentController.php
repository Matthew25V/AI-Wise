<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\AssessmentService;
use App\Services\ProgressService;

/**
 * Handles final module assessments, randomized attempts, grading, review feedback, and retakes.
 */
class AssessmentController
{
    public function overview(string $moduleId): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $mid = (int) $moduleId;
        $progress = new ProgressService();
        $moduleState = $progress->getModuleStateForStudent((int) $user['id'], $mid);

        if (!$moduleState) {
            abort_error(404);
        }
        if (!$moduleState['is_unlocked']) {
            abort_error(403, 'Complete the previous module before accessing this assessment.');
        }

        $service = new AssessmentService();
        $assessment = $service->getAssessmentByModule($mid);
        if (!$assessment) {
            abort_error(404);
        }

        $attempts = $service->getStudentAttemptHistory((int) $user['id'], (int) $assessment['id']);
        $inProgressAttempt = null;
        foreach ($attempts as $att) {
            if ($att['status'] === 'in_progress') {
                $inProgressAttempt = $att;
                break;
            }
        }

        view('student/assessment_overview', [
            'pageTitle' => 'Module ' . $moduleState['module_number'] . ' Final Assessment',
            'module' => $moduleState,
            'assessment' => $assessment,
            'attempts' => $attempts,
            'inProgressAttempt' => $inProgressAttempt,
        ], 'dashboard');
    }

    public function start(string $moduleId): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $mid = (int) $moduleId;
        $progress = new ProgressService();
        if (!$progress->canAccessModule((int) $user['id'], $mid)) {
            abort_error(403, 'You cannot start an assessment in a locked module.');
        }

        $service = new AssessmentService();
        $assessment = $service->getAssessmentByModule($mid);
        if (!$assessment) {
            abort_error(404);
        }

        $attemptId = $service->startOrResumeAttempt((int) $user['id'], (int) $assessment['id']);
        redirect('student/assessments/attempt/' . $attemptId);
    }

    public function take(string $attemptId): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $aid = (int) $attemptId;
        $service = new AssessmentService();
        $data = $service->getAttemptForTaking($aid, (int) $user['id']);
        if (!$data) {
            abort_error(404, 'Assessment attempt not found.');
        }

        if ($data['attempt']['status'] === 'submitted') {
            redirect('student/assessments/attempt/' . $aid . '/review');
        }

        $progress = new ProgressService();
        if (!$progress->canAccessModule((int) $user['id'], (int) $data['attempt']['module_id'])) {
            abort_error(403);
        }

        view('student/assessment_take', [
            'pageTitle' => $data['attempt']['assessment_title'] . ' — Attempt #' . $data['attempt']['attempt_number'],
            'attempt' => $data['attempt'],
            'questions' => $data['questions'],
        ], 'dashboard');
    }

    public function submit(string $attemptId): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $aid = (int) $attemptId;
        $answers = is_array($_POST['answers'] ?? null) ? $_POST['answers'] : [];

        $service = new AssessmentService();
        $res = $service->submitAttempt($aid, (int) $user['id'], $answers);
        if (!$res['ok']) {
            flash('danger', $res['error'] ?? 'Could not submit assessment.');
            redirect('student/assessments/attempt/' . $aid);
        }

        if ($res['passed']) {
            flash('success', 'Congratulations! You passed the assessment with ' . number_format($res['score_percent'], 1) . '%.');
        } else {
            flash('warning', 'You scored ' . number_format($res['score_percent'], 1) . '%. At least 70% is required to pass—review your feedback below and retake anytime.');
        }

        redirect('student/assessments/attempt/' . $aid . '/review');
    }

    public function review(string $attemptId): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $aid = (int) $attemptId;
        $service = new AssessmentService();
        $review = $service->getAttemptReview($aid, $user);
        if (!$review) {
            abort_error(404, 'Submitted assessment attempt not found.');
        }

        $progress = new ProgressService();
        $moduleState = $progress->getModuleStateForStudent((int) $user['id'], (int) $review['attempt']['module_id']);

        view('student/assessment_review', [
            'pageTitle' => 'Assessment Results — Attempt #' . $review['attempt']['attempt_number'],
            'review' => $review,
            'module' => $moduleState,
        ], 'dashboard');
    }
}

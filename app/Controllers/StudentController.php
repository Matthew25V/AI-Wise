<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\AnnouncementService;
use App\Services\ProgressService;
use App\Services\SurveyService;

/**
 * Handles student dashboard, curriculum overview, research surveys, prompt lab, notes, and announcements.
 */
class StudentController
{
    public function dashboard(): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $studentId = (int) $user['id'];
        $progress = new ProgressService();
        $state = $progress->getStudentCurriculumState($studentId);

        $annService = new AnnouncementService();
        $announcements = $annService->getVisibleForStudent($studentId, 5);

        $surveyService = new SurveyService();
        $surveys = $surveyService->getStudentSurveys($studentId);

        view('student/dashboard', [
            'pageTitle' => 'Student Dashboard',
            'curriculum' => $state,
            'announcements' => $announcements,
            'surveys' => $surveys,
        ], 'dashboard');
    }

    public function modules(): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $progress = new ProgressService();
        $state = $progress->getStudentCurriculumState((int) $user['id']);

        view('student/modules', [
            'pageTitle' => 'My Learning Modules',
            'curriculum' => $state,
        ], 'dashboard');
    }

    public function announcements(): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $annService = new AnnouncementService();
        $announcements = $annService->getVisibleForStudent((int) $user['id']);

        view('student/announcements', [
            'pageTitle' => 'Announcements',
            'announcements' => $announcements,
        ], 'dashboard');
    }

    public function showSurvey(string $type): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $surveyType = $type === 'post' ? 'post' : ($type === 'pre' ? 'pre' : '');
        if ($surveyType === '') {
            abort_error(404, 'Research survey type not found.');
        }

        $service = new SurveyService();
        $existing = $service->getStudentSurveys((int) $user['id']);

        view('student/survey', [
            'pageTitle' => $surveyType === 'pre' ? 'Pre-Test Research Survey' : 'Post-Test Research Survey',
            'surveyType' => $surveyType,
            'instrument' => $service->getInstrument(),
            'existing' => $existing[$surveyType] ?? null,
            'surveys' => $existing,
        ], 'dashboard');
    }

    public function submitSurvey(string $type): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $surveyType = $type === 'post' ? 'post' : ($type === 'pre' ? 'pre' : '');
        if ($surveyType === '') {
            abort_error(404, 'Research survey type not found.');
        }

        $service = new SurveyService();
        $res = $service->submitSurvey((int) $user['id'], $surveyType, $_POST);

        if (!$res['ok']) {
            flash('danger', $res['error'] ?? 'Could not save your research survey.');
            redirect('student/survey/' . $surveyType);
        }

        $label = $surveyType === 'pre' ? 'Pre-Test' : 'Post-Test';
        flash('success', $label . ' AI Usage & Learning Engagement Survey saved. Thank you for contributing to the CMDI research study.');
        redirect('student/dashboard');
    }

    public function promptLab(): void
    {
        AuthMiddleware::requireRole(['student']);
        view('student/prompt_lab', [
            'pageTitle' => 'Offline Prompt Quality Lab',
        ], 'dashboard');
    }

    public function notes(): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $progress = new ProgressService();
        $entries = $progress->getStudentNotesAndBookmarks((int) $user['id']);

        view('student/notes', [
            'pageTitle' => 'My Study Notes & Bookmarks',
            'entries' => $entries,
        ], 'dashboard');
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\AnnouncementService;

/**
 * Handles role-scoped announcement management for Teachers and Administrators.
 */
class AnnouncementController
{
    public function teacherIndex(): void
    {
        $user = AuthMiddleware::requireRole(['teacher']);
        $service = new AnnouncementService();
        $announcements = $service->getVisibleForTeacher((int) $user['id']);

        $secStmt = db()->prepare(
            'SELECT s.id, s.name, s.school_year, gl.name AS grade_name
             FROM teacher_assignments ta
             INNER JOIN sections s ON s.id = ta.section_id
             INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE ta.teacher_id = ? AND s.is_active = 1
             ORDER BY gl.sort_order ASC, s.name ASC'
        );
        $secStmt->execute([(int) $user['id']]);
        $sections = $secStmt->fetchAll();

        view('teacher/announcements', [
            'pageTitle' => 'Section Announcements',
            'announcements' => $announcements,
            'sections' => $sections,
            'isAdmin' => false,
            'basePath' => 'teacher/announcements',
        ], 'dashboard');
    }

    public function adminIndex(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $service = new AnnouncementService();
        $announcements = $service->getAllForAdmin();

        $sections = db()->query(
            'SELECT s.id, s.name, s.school_year, gl.name AS grade_name
             FROM sections s
             INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE s.is_active = 1
             ORDER BY gl.sort_order ASC, s.name ASC'
        )->fetchAll();

        view('teacher/announcements', [
            'pageTitle' => 'Campus & Section Announcements',
            'announcements' => $announcements,
            'sections' => $sections,
            'isAdmin' => true,
            'basePath' => 'admin/announcements',
        ], 'dashboard');
    }

    public function store(): void
    {
        $user = AuthMiddleware::requireRole(['teacher', 'admin']);
        $service = new AnnouncementService();
        $res = $service->createAnnouncement($user, $_POST);

        $redirectBase = $user['role'] === 'admin' ? 'admin/announcements' : 'teacher/announcements';
        if (!$res['ok']) {
            flash('danger', $res['error'] ?? 'Unable to publish announcement.');
        } else {
            flash('success', 'Announcement published successfully.');
        }
        redirect($redirectBase);
    }

    public function delete(string $id): void
    {
        $user = AuthMiddleware::requireRole(['teacher', 'admin']);
        $service = new AnnouncementService();
        $service->deleteAnnouncement((int) $id, $user);

        $redirectBase = $user['role'] === 'admin' ? 'admin/announcements' : 'teacher/announcements';
        flash('info', 'Announcement removed.');
        redirect($redirectBase);
    }
}

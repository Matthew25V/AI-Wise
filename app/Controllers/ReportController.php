<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\ReportService;

/**
 * Handles PDF-only institutional report options and authorized PDF downloads.
 */
class ReportController
{
    public function teacherIndex(): void
    {
        $user = AuthMiddleware::requireRole(['teacher']);
        $pdo = db();

        $secStmt = $pdo->prepare(
            'SELECT s.id, s.name, s.school_year, gl.name AS grade_name, gl.id AS grade_level_id
             FROM teacher_assignments ta
             INNER JOIN sections s ON s.id = ta.section_id
             INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE ta.teacher_id = ? AND s.is_active = 1
             ORDER BY gl.sort_order ASC, s.name ASC'
        );
        $secStmt->execute([(int) $user['id']]);
        $sections = $secStmt->fetchAll();

        $stuStmt = $pdo->prepare(
            "SELECT DISTINCT u.id, u.full_name, u.username, s.name AS section_name
             FROM student_enrollments se
             INNER JOIN users u ON u.id = se.student_id
             INNER JOIN sections s ON s.id = se.section_id
             INNER JOIN teacher_assignments ta ON ta.section_id = s.id
             WHERE ta.teacher_id = ? AND se.status = 'active' AND u.role = 'student'
             ORDER BY u.full_name ASC"
        );
        $stuStmt->execute([(int) $user['id']]);
        $students = $stuStmt->fetchAll();

        view('admin/reports', [
            'pageTitle' => 'Class PDF Reports',
            'reportTypes' => ReportService::REPORT_TYPES,
            'grades' => [],
            'sections' => $sections,
            'students' => $students,
            'isAdmin' => false,
            'generateAction' => 'teacher/reports/generate',
        ], 'dashboard');
    }

    public function adminIndex(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $pdo = db();

        $grades = $pdo->query('SELECT id, name FROM grade_levels WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
        $sections = $pdo->query(
            'SELECT s.id, s.name, s.school_year, gl.name AS grade_name
             FROM sections s
             INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE s.is_active = 1
             ORDER BY gl.sort_order ASC, s.name ASC'
        )->fetchAll();
        $students = $pdo->query(
            "SELECT id, full_name, username FROM users WHERE role = 'student' ORDER BY full_name ASC"
        )->fetchAll();

        view('admin/reports', [
            'pageTitle' => 'PDF Reports',
            'reportTypes' => ReportService::REPORT_TYPES,
            'grades' => $grades,
            'sections' => $sections,
            'students' => $students,
            'isAdmin' => true,
            'generateAction' => 'admin/reports/generate',
        ], 'dashboard');
    }

    public function generate(): void
    {
        $user = AuthMiddleware::requireRole(['admin', 'teacher']);
        $reportType = (string) ($_GET['type'] ?? 'student_progress');
        $filters = [
            'grade_level_id' => $user['role'] === 'admin' ? ($_GET['grade_level_id'] ?? '') : '',
            'section_id' => $_GET['section_id'] ?? '',
            'student_id' => $_GET['student_id'] ?? '',
        ];

        $service = new ReportService();
        $pdfData = $service->generateReportPdf($user, $reportType, $filters);

        header('X-Content-Type-Options: nosniff');
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $pdfData['filename'] . '"');
        header('Content-Length: ' . strlen($pdfData['content']));
        header('Cache-Control: private, no-store, max-age=0');

        echo $pdfData['content'];
        exit;
    }
}

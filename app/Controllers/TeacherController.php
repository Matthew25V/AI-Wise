<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\ActivityService;
use App\Services\AnnouncementService;
use App\Services\ProgressService;
use App\Services\SurveyService;

/**
 * Handles teacher dashboard, assigned section monitoring, student drill-downs, and activity verification.
 */
class TeacherController
{
    public function dashboard(): void
    {
        $user = AuthMiddleware::requireRole(['teacher']);
        $teacherId = (int) $user['id'];
        $pdo = db();

        $secStmt = $pdo->prepare(
            "SELECT s.id, s.name AS section_name, s.school_year, gl.name AS grade_name,
                    (SELECT COUNT(*) FROM student_enrollments se
                     INNER JOIN users u ON u.id = se.student_id
                     WHERE se.section_id = s.id AND se.status = 'active' AND u.status = 'active') AS student_count
             FROM teacher_assignments ta
             INNER JOIN sections s ON s.id = ta.section_id
             INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE ta.teacher_id = ? AND s.is_active = 1
             ORDER BY gl.sort_order ASC, s.name ASC"
        );
        $secStmt->execute([$teacherId]);
        $assignedSections = $secStmt->fetchAll();

        $totalStudents = 0;
        foreach ($assignedSections as $sec) {
            $totalStudents += (int) $sec['student_count'];
        }

        $activityService = new ActivityService();
        $allReviews = $activityService->getReviewQueue($user);
        $pendingCount = 0;
        foreach ($allReviews as $rev) {
            if (in_array($rev['status'], ['submitted', 'under_review'], true)) {
                $pendingCount++;
            }
        }

        $annService = new AnnouncementService();
        $announcements = $annService->getVisibleForTeacher($teacherId, 5);

        $sectionIds = array_map(static fn (array $s): int => (int) $s['id'], $assignedSections);
        $analytics = (new SurveyService())->getAggregatedAnalytics($sectionIds);
        $atRiskStudents = (new ProgressService())->getAtRiskStudents($sectionIds);

        view('teacher/dashboard', [
            'pageTitle' => 'Teacher Dashboard',
            'assignedSections' => $assignedSections,
            'totalStudents' => $totalStudents,
            'pendingReviewsCount' => $pendingCount,
            'recentPending' => array_slice(array_values(array_filter(
                $allReviews,
                static fn (array $r): bool => in_array($r['status'], ['submitted', 'under_review'], true)
            )), 0, 5),
            'announcements' => $announcements,
            'analytics' => $analytics,
            'atRiskStudents' => $atRiskStudents,
        ], 'dashboard');
    }

    public function sections(): void
    {
        $user = AuthMiddleware::requireRole(['teacher']);
        $stmt = db()->prepare(
            "SELECT s.id, s.name AS section_name, s.school_year, s.description, gl.name AS grade_name,
                    (SELECT COUNT(*) FROM student_enrollments se
                     INNER JOIN users u ON u.id = se.student_id
                     WHERE se.section_id = s.id AND se.status = 'active') AS student_count
             FROM teacher_assignments ta
             INNER JOIN sections s ON s.id = ta.section_id
             INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE ta.teacher_id = ? AND s.is_active = 1
             ORDER BY gl.sort_order ASC, s.name ASC"
        );
        $stmt->execute([(int) $user['id']]);
        $sections = $stmt->fetchAll();

        view('teacher/sections', [
            'pageTitle' => 'Assigned Sections',
            'sections' => $sections,
        ], 'dashboard');
    }

    public function sectionDetail(string $id): void
    {
        $user = AuthMiddleware::requireRole(['teacher']);
        $sectionId = (int) $id;
        $pdo = db();

        $chk = $pdo->prepare('SELECT 1 FROM teacher_assignments WHERE teacher_id = ? AND section_id = ? LIMIT 1');
        $chk->execute([(int) $user['id'], $sectionId]);
        if (!$chk->fetchColumn()) {
            abort_error(403, 'You are not assigned to this section and cannot view its student records.');
        }

        $secStmt = $pdo->prepare(
            'SELECT s.*, gl.name AS grade_name, gl.strand
             FROM sections s
             INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE s.id = ? LIMIT 1'
        );
        $secStmt->execute([$sectionId]);
        $section = $secStmt->fetch();
        if (!$section) {
            abort_error(404, 'Section not found.');
        }

        $progressService = new ProgressService();
        $studentsProgress = $progressService->getSectionStudentsProgress($sectionId);
        $analytics = (new SurveyService())->getAggregatedAnalytics([$sectionId]);
        $atRiskStudents = $progressService->getAtRiskStudents([$sectionId]);

        view('teacher/section_detail', [
            'pageTitle' => $section['grade_name'] . ' — ' . $section['name'],
            'section' => $section,
            'studentsProgress' => $studentsProgress,
            'analytics' => $analytics,
            'atRiskStudents' => $atRiskStudents,
        ], 'dashboard');
    }

    public function studentDetail(string $id): void
    {
        $user = AuthMiddleware::requireRole(['teacher']);
        $studentId = (int) $id;
        $pdo = db();

        $stmt = $pdo->prepare(
            "SELECT u.id, u.username, u.full_name, u.email, u.status, u.last_login_at,
                    se.section_id, s.name AS section_name, s.school_year, gl.name AS grade_name
             FROM users u
             INNER JOIN student_enrollments se ON se.student_id = u.id AND se.status = 'active'
             INNER JOIN sections s ON s.id = se.section_id
             INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
             INNER JOIN teacher_assignments ta ON ta.section_id = s.id
             WHERE u.id = ? AND u.role = 'student' AND ta.teacher_id = ?
             LIMIT 1"
        );
        $stmt->execute([$studentId, (int) $user['id']]);
        $student = $stmt->fetch();
        if (!$student) {
            abort_error(403, 'You do not have permission to view this student record.');
        }

        $progressService = new ProgressService();
        $curriculum = $progressService->getStudentCurriculumState($studentId);

        $attStmt = $pdo->prepare(
            "SELECT aa.*, m.module_number, m.title AS module_title
             FROM assessment_attempts aa
             INNER JOIN assessments a ON a.id = aa.assessment_id
             INNER JOIN modules m ON m.id = a.module_id
             WHERE aa.student_id = ? AND aa.status = 'submitted'
             ORDER BY aa.submitted_at DESC, aa.id DESC"
        );
        $attStmt->execute([$studentId]);
        $attempts = $attStmt->fetchAll();

        view('teacher/student_detail', [
            'pageTitle' => 'Student Progress — ' . $student['full_name'],
            'student' => $student,
            'curriculum' => $curriculum,
            'attempts' => $attempts,
        ], 'dashboard');
    }

    public function reviews(): void
    {
        $user = AuthMiddleware::requireRole(['teacher']);
        $statusFilter = isset($_GET['status']) ? (string) $_GET['status'] : 'all';
        $sectionFilter = isset($_GET['section_id']) && $_GET['section_id'] !== '' ? (int) $_GET['section_id'] : null;

        $secStmt = db()->prepare(
            'SELECT s.id, s.name, gl.name AS grade_name
             FROM teacher_assignments ta
             INNER JOIN sections s ON s.id = ta.section_id
             INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE ta.teacher_id = ? AND s.is_active = 1
             ORDER BY gl.sort_order ASC, s.name ASC'
        );
        $secStmt->execute([(int) $user['id']]);
        $assignedSections = $secStmt->fetchAll();

        if ($sectionFilter !== null) {
            $allowedIds = array_map(static fn (array $s): int => (int) $s['id'], $assignedSections);
            if (!in_array($sectionFilter, $allowedIds, true)) {
                abort_error(403, 'You are not authorized to filter by that section.');
            }
        }

        $service = new ActivityService();
        $submissions = $service->getReviewQueue($user, $statusFilter, $sectionFilter);

        view('teacher/reviews', [
            'pageTitle' => 'Practical Activity Reviews',
            'submissions' => $submissions,
            'assignedSections' => $assignedSections,
            'statusFilter' => $statusFilter,
            'sectionFilter' => $sectionFilter,
            'reviewBasePath' => 'teacher/reviews',
        ], 'dashboard');
    }

    public function reviewDetail(string $submissionId): void
    {
        $user = AuthMiddleware::requireRole(['teacher']);
        $service = new ActivityService();
        $detail = $service->getSubmissionDetailForReviewer((int) $submissionId, $user);
        if (!$detail) {
            abort_error(404, 'Activity submission not found.');
        }

        view('teacher/review_detail', [
            'pageTitle' => 'Review Submission — ' . $detail['submission']['student_name'],
            'detail' => $detail,
            'reviewBasePath' => 'teacher/reviews',
        ], 'dashboard');
    }

    public function submitReview(string $submissionId): void
    {
        $user = AuthMiddleware::requireRole(['teacher']);
        $sid = (int) $submissionId;
        $decision = (string) ($_POST['decision'] ?? '');
        $feedback = (string) ($_POST['feedback'] ?? '');
        $rubric = isset($_POST['rubric']) && is_array($_POST['rubric']) ? $_POST['rubric'] : [];

        $service = new ActivityService();
        $res = $service->submitReview($sid, $user, $decision, $feedback, $rubric);

        if (!$res['ok']) {
            flash('danger', $res['error'] ?? 'Could not save review decision.');
        } else {
            $label = ucfirst(str_replace('_', ' ', $decision));
            flash('success', "Activity review recorded as: $label.");
        }

        redirect('teacher/reviews/' . $sid);
    }
}

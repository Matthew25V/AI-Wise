<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\ActivityService;
use App\Services\AI\AIProviderFactory;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\DemoDataService;
use App\Services\ProgressService;
use App\Services\SurveyService;
use Throwable;

/**
 * Handles administrator dashboard, user lifecycle, academic structure, curriculum management,
 * activity verification override, and platform configuration.
 */
class AdminController
{
    public function dashboard(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $pdo = db();

        $totalStudents = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
        $totalTeachers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'")->fetchColumn();
        $activeSections = (int) $pdo->query('SELECT COUNT(*) FROM sections WHERE is_active = 1')->fetchColumn();

        $gradeEnrollStmt = $pdo->query(
            "SELECT gl.name, COUNT(u.id) AS cnt
             FROM grade_levels gl
             LEFT JOIN sections s ON s.grade_level_id = gl.id
             LEFT JOIN student_enrollments se ON se.section_id = s.id AND se.status = 'active'
             LEFT JOIN users u ON u.id = se.student_id AND u.status = 'active' AND u.role = 'student'
             GROUP BY gl.id
             ORDER BY gl.sort_order ASC"
        );
        $gradeCounts = [];
        foreach ($gradeEnrollStmt->fetchAll() as $row) {
            $gradeCounts[$row['name']] = (int) $row['cnt'];
        }

        // Compute completed modules across all student accounts from actual progress records
        $studentIds = $pdo->query("SELECT id FROM users WHERE role = 'student'")->fetchAll(\PDO::FETCH_COLUMN);
        $progressService = new ProgressService();
        $totalCompletedModules = 0;
        foreach ($studentIds as $sid) {
            $st = $progressService->getStudentCurriculumState((int) $sid);
            $totalCompletedModules += $st['completed_modules'];
        }

        $pendingReviews = (int) $pdo->query(
            "SELECT COUNT(*) FROM activity_submissions sub
             INNER JOIN (
                SELECT activity_id, student_id, MAX(version_number) AS max_ver
                FROM activity_submissions
                GROUP BY activity_id, student_id
             ) latest ON latest.activity_id = sub.activity_id AND latest.student_id = sub.student_id AND latest.max_ver = sub.version_number
             WHERE sub.status IN ('submitted', 'under_review')"
        )->fetchColumn();

        $recentActivity = $pdo->query(
            "SELECT event_type, summary, status_key, event_at
             FROM (
                SELECT 'Account Created' AS event_type,
                       CONCAT(full_name, ' (@', username, ') — ', role) AS summary,
                       status AS status_key,
                       created_at AS event_at
                FROM users
                UNION ALL
                SELECT 'Activity Submission' AS event_type,
                       CONCAT(u.full_name, ' — Module ', m.module_number, ' (v', sub.version_number, ')') AS summary,
                       sub.status AS status_key,
                       COALESCE(sub.submitted_at, sub.updated_at) AS event_at
                FROM activity_submissions sub
                INNER JOIN users u ON u.id = sub.student_id
                INNER JOIN activities a ON a.id = sub.activity_id
                INNER JOIN modules m ON m.id = a.module_id
                WHERE sub.status <> 'draft'
                UNION ALL
                SELECT 'Final Assessment' AS event_type,
                       CONCAT(u.full_name, ' — Module ', m.module_number, ' (', ROUND(aa.score_percent, 1), '%)') AS summary,
                       IF(aa.passed = 1, 'passed', 'failed') AS status_key,
                       aa.submitted_at AS event_at
                FROM assessment_attempts aa
                INNER JOIN users u ON u.id = aa.student_id
                INNER JOIN assessments a ON a.id = aa.assessment_id
                INNER JOIN modules m ON m.id = a.module_id
                WHERE aa.status = 'submitted'
                UNION ALL
                SELECT 'Database Backup' AS event_type,
                       filename AS summary,
                       backup_type AS status_key,
                       created_at AS event_at
                FROM backup_records
             ) recent_events
             ORDER BY event_at DESC
             LIMIT 8"
        )->fetchAll();

        $analytics = (new SurveyService())->getAggregatedAnalytics(null);
        $atRiskStudents = $progressService->getAtRiskStudents(null);

        view('admin/dashboard', [
            'pageTitle' => 'Administrator Dashboard',
            'stats' => [
                'total_students' => $totalStudents,
                'total_teachers' => $totalTeachers,
                'active_sections' => $activeSections,
                'grade_11' => $gradeCounts['Grade 11'] ?? 0,
                'grade_12' => $gradeCounts['Grade 12'] ?? 0,
                'completed_modules' => $totalCompletedModules,
                'pending_reviews' => $pendingReviews,
                'at_risk' => count($atRiskStudents),
            ],
            'recentActivity' => $recentActivity,
            'analytics' => $analytics,
            'atRiskStudents' => $atRiskStudents,
        ], 'dashboard');
    }

    public function users(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $pdo = db();

        $search = trim((string) ($_GET['q'] ?? ''));
        $roleFilter = (string) ($_GET['role'] ?? 'all');
        $statusFilter = (string) ($_GET['status'] ?? 'all');

        $sql = "SELECT u.*,
                       s.name AS section_name, gl.name AS grade_name,
                       (SELECT GROUP_CONCAT(CONCAT(gl2.name, ' ', s2.name) SEPARATOR ', ')
                        FROM teacher_assignments ta2
                        INNER JOIN sections s2 ON s2.id = ta2.section_id
                        INNER JOIN grade_levels gl2 ON gl2.id = s2.grade_level_id
                        WHERE ta2.teacher_id = u.id) AS teacher_sections
                FROM users u
                LEFT JOIN student_enrollments se ON se.student_id = u.id AND se.status = 'active'
                LEFT JOIN sections s ON s.id = se.section_id
                LEFT JOIN grade_levels gl ON gl.id = s.grade_level_id
                WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (u.username LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if (in_array($roleFilter, ['admin', 'teacher', 'student'], true)) {
            $sql .= ' AND u.role = ?';
            $params[] = $roleFilter;
        }
        if (in_array($statusFilter, ['active', 'inactive'], true)) {
            $sql .= ' AND u.status = ?';
            $params[] = $statusFilter;
        }

        $sql .= ' ORDER BY FIELD(u.role, "admin", "teacher", "student"), u.full_name ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll();

        $sections = $pdo->query(
            'SELECT s.id, s.name, s.school_year, gl.name AS grade_name
             FROM sections s
             INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE s.is_active = 1
             ORDER BY gl.sort_order ASC, s.name ASC'
        )->fetchAll();

        $issuedCredential = $_SESSION['_flash_credential'] ?? null;
        unset($_SESSION['_flash_credential']);

        view('admin/users', [
            'pageTitle' => 'User Management',
            'users' => $users,
            'sections' => $sections,
            'search' => $search,
            'roleFilter' => $roleFilter,
            'statusFilter' => $statusFilter,
            'issuedCredential' => $issuedCredential,
        ], 'dashboard');
    }

    public function createUser(): void
    {
        $admin = AuthMiddleware::requireRole(['admin']);
        set_old($_POST);

        $auth = new AuthService();
        $res = $auth->createUser($_POST, (int) $admin['id'], true);

        if (!$res['ok']) {
            flash('danger', $res['error'] ?? 'Could not create user account.');
            redirect('admin/users');
        }

        clear_old();
        $_SESSION['_flash_credential'] = [
            'label' => 'New Account Temporary Credentials',
            'username' => trim((string) ($_POST['username'] ?? '')),
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'role' => (string) ($_POST['role'] ?? ''),
            'temp_password' => $res['temp_password'],
        ];
        flash('success', 'User account created successfully. Share the temporary password below securely; the user must change it upon first login.');
        redirect('admin/users');
    }

    public function editUserForm(string $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $uid = (int) $id;
        $pdo = db();

        $stmt = $pdo->prepare(
            "SELECT u.*, se.section_id AS active_section_id
             FROM users u
             LEFT JOIN student_enrollments se ON se.student_id = u.id AND se.status = 'active'
             WHERE u.id = ? LIMIT 1"
        );
        $stmt->execute([$uid]);
        $targetUser = $stmt->fetch();
        if (!$targetUser) {
            abort_error(404, 'User not found.');
        }

        $tSecStmt = $pdo->prepare('SELECT section_id FROM teacher_assignments WHERE teacher_id = ?');
        $tSecStmt->execute([$uid]);
        $teacherSectionIds = array_map('intval', $tSecStmt->fetchAll(\PDO::FETCH_COLUMN));

        $sections = $pdo->query(
            'SELECT s.id, s.name, s.school_year, gl.name AS grade_name
             FROM sections s
             INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE s.is_active = 1
             ORDER BY gl.sort_order ASC, s.name ASC'
        )->fetchAll();

        view('admin/user_edit', [
            'pageTitle' => 'Edit User — ' . $targetUser['full_name'],
            'targetUser' => $targetUser,
            'teacherSectionIds' => $teacherSectionIds,
            'sections' => $sections,
        ], 'dashboard');
    }

    public function updateUser(string $id): void
    {
        $admin = AuthMiddleware::requireRole(['admin']);
        $uid = (int) $id;
        $pdo = db();

        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$uid]);
        $target = $stmt->fetch();
        if (!$target) {
            abort_error(404);
        }

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $role = (string) ($_POST['role'] ?? $target['role']);
        $status = (string) ($_POST['status'] ?? $target['status']);

        if ($fullName === '') {
            flash('danger', 'Full name cannot be empty.');
            redirect('admin/users/' . $uid . '/edit');
        }
        if (!in_array($role, ['admin', 'teacher', 'student'], true)) {
            $role = $target['role'];
        }
        if (!in_array($status, ['active', 'inactive'], true)) {
            $status = $target['status'];
        }
        if ($uid === (int) $admin['id'] && ($status !== 'active' || $role !== 'admin')) {
            flash('danger', 'You cannot deactivate or remove administrator privileges from your own active account.');
            redirect('admin/users/' . $uid . '/edit');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('danger', 'Please provide a valid email address or leave it blank.');
            redirect('admin/users/' . $uid . '/edit');
        }

        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, role = ?, status = ? WHERE id = ?');
            $upd->execute([$fullName, $email !== '' ? $email : null, $role, $status, $uid]);

            if ($role === 'student') {
                $pdo->prepare('DELETE FROM teacher_assignments WHERE teacher_id = ?')->execute([$uid]);
                $newSectionId = isset($_POST['section_id']) && $_POST['section_id'] !== '' ? (int) $_POST['section_id'] : null;
                $pdo->prepare("UPDATE student_enrollments SET status = 'transferred' WHERE student_id = ? AND status = 'active'")->execute([$uid]);
                if ($newSectionId !== null && $newSectionId > 0) {
                    $pdo->prepare("INSERT INTO student_enrollments (student_id, section_id, status) VALUES (?, ?, 'active')")->execute([$uid, $newSectionId]);
                }
            } elseif ($role === 'teacher') {
                $pdo->prepare("UPDATE student_enrollments SET status = 'transferred' WHERE student_id = ? AND status = 'active'")->execute([$uid]);
                $tSecIds = array_values(array_unique(array_filter(array_map('intval', $_POST['teacher_section_ids'] ?? []))));
                $pdo->prepare('DELETE FROM teacher_assignments WHERE teacher_id = ?')->execute([$uid]);
                $ins = $pdo->prepare('INSERT IGNORE INTO teacher_assignments (teacher_id, section_id) VALUES (?, ?)');
                foreach ($tSecIds as $sid) {
                    $ins->execute([$uid, $sid]);
                }
            } else {
                $pdo->prepare("UPDATE student_enrollments SET status = 'transferred' WHERE student_id = ? AND status = 'active'")->execute([$uid]);
                $pdo->prepare('DELETE FROM teacher_assignments WHERE teacher_id = ?')->execute([$uid]);
            }

            $pdo->commit();
            flash('success', 'User account updated successfully.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            app_log('error', 'User update failed', ['error' => $e->getMessage()]);
            flash('danger', 'Could not update user account.');
        }

        redirect('admin/users');
    }

    public function toggleUserStatus(string $id): void
    {
        $admin = AuthMiddleware::requireRole(['admin']);
        $uid = (int) $id;
        if ($uid === (int) $admin['id']) {
            flash('danger', 'You cannot deactivate your own active administrator session.');
            redirect('admin/users');
        }

        $stmt = db()->prepare('SELECT id, status, full_name FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$uid]);
        $target = $stmt->fetch();
        if (!$target) {
            abort_error(404);
        }

        $next = $target['status'] === 'active' ? 'inactive' : 'active';
        db()->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$next, $uid]);
        flash('success', $target['full_name'] . ' is now ' . $next . '.');
        redirect('admin/users');
    }

    public function resetUserPassword(string $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $uid = (int) $id;
        $auth = new AuthService();
        $res = $auth->resetPassword($uid);

        if (!$res['ok']) {
            flash('danger', $res['error'] ?? 'Could not reset password.');
            redirect('admin/users');
        }

        $_SESSION['_flash_credential'] = [
            'label' => 'Password Reset Temporary Credentials',
            'username' => $res['username'],
            'full_name' => $res['username'],
            'role' => 'Reset',
            'temp_password' => $res['temp_password'],
        ];
        flash('success', 'Password reset for @' . $res['username'] . '. The user will be required to change this temporary password upon logging in.');
        redirect('admin/users');
    }

    public function academics(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $pdo = db();

        $grades = $pdo->query('SELECT * FROM grade_levels ORDER BY sort_order ASC, id ASC')->fetchAll();
        $sections = $pdo->query(
            "SELECT s.*, gl.name AS grade_name, gl.strand,
                    (SELECT COUNT(*) FROM student_enrollments se WHERE se.section_id = s.id AND se.status = 'active') AS student_count,
                    (SELECT GROUP_CONCAT(u.full_name SEPARATOR ', ')
                     FROM teacher_assignments ta
                     INNER JOIN users u ON u.id = ta.teacher_id
                     WHERE ta.section_id = s.id) AS teacher_names
             FROM sections s
             INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
             ORDER BY gl.sort_order ASC, s.name ASC"
        )->fetchAll();

        $students = $pdo->query(
            "SELECT u.id, u.full_name, u.username, se.section_id, s.name AS current_section, gl.name AS current_grade
             FROM users u
             LEFT JOIN student_enrollments se ON se.student_id = u.id AND se.status = 'active'
             LEFT JOIN sections s ON s.id = se.section_id
             LEFT JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE u.role = 'student' AND u.status = 'active'
             ORDER BY u.full_name ASC"
        )->fetchAll();

        $teachers = $pdo->query(
            "SELECT id, full_name, username FROM users WHERE role = 'teacher' AND status = 'active' ORDER BY full_name ASC"
        )->fetchAll();

        $teacherAssignments = $pdo->query(
            "SELECT ta.id, ta.teacher_id, ta.section_id, u.full_name AS teacher_name, u.username,
                    s.name AS section_name, gl.name AS grade_name, s.school_year
             FROM teacher_assignments ta
             INNER JOIN users u ON u.id = ta.teacher_id
             INNER JOIN sections s ON s.id = ta.section_id
             INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
             ORDER BY gl.sort_order ASC, s.name ASC, u.full_name ASC"
        )->fetchAll();

        view('admin/academics', [
            'pageTitle' => 'Grade Levels & Sections',
            'grades' => $grades,
            'sections' => $sections,
            'students' => $students,
            'teachers' => $teachers,
            'teacherAssignments' => $teacherAssignments,
        ], 'dashboard');
    }

    public function createGrade(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $name = trim((string) ($_POST['name'] ?? ''));
        $strand = trim((string) ($_POST['strand'] ?? 'TVL-ICT'));
        $sortOrder = max(1, (int) ($_POST['sort_order'] ?? 1));

        if ($name === '' || $strand === '') {
            flash('danger', 'Grade level name and strand are required.');
            redirect('admin/academics');
        }

        try {
            $ins = db()->prepare('INSERT INTO grade_levels (name, strand, sort_order, is_active) VALUES (?, ?, ?, 1)');
            $ins->execute([$name, $strand, $sortOrder]);
            flash('success', "Grade level '$name' added.");
        } catch (Throwable $e) {
            flash('danger', 'Could not add grade level (it may already exist).');
        }
        redirect('admin/academics');
    }

    public function createSection(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $gradeId = (int) ($_POST['grade_level_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $schoolYear = trim((string) ($_POST['school_year'] ?? get_setting('current_school_year', '2026-2027')));
        $description = trim((string) ($_POST['description'] ?? ''));

        if ($gradeId <= 0 || $name === '' || $schoolYear === '') {
            flash('danger', 'Grade level, section name, and school year are required.');
            redirect('admin/academics');
        }

        try {
            $ins = db()->prepare('INSERT INTO sections (grade_level_id, name, school_year, description, is_active) VALUES (?, ?, ?, ?, 1)');
            $ins->execute([$gradeId, $name, $schoolYear, $description !== '' ? $description : null]);
            flash('success', "Section '$name' created.");
        } catch (Throwable $e) {
            flash('danger', 'Section already exists for this grade level and school year.');
        }
        redirect('admin/academics');
    }

    public function updateSection(string $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $sid = (int) $id;
        $name = trim((string) ($_POST['name'] ?? ''));
        $schoolYear = trim((string) ($_POST['school_year'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $isActive = isset($_POST['is_active']) && $_POST['is_active'] === '1' ? 1 : 0;

        if ($name === '' || $schoolYear === '') {
            flash('danger', 'Section name and school year cannot be empty.');
            redirect('admin/academics');
        }

        try {
            $upd = db()->prepare('UPDATE sections SET name = ?, school_year = ?, description = ?, is_active = ? WHERE id = ?');
            $upd->execute([$name, $schoolYear, $description !== '' ? $description : null, $isActive, $sid]);
            flash('success', "Section '$name' updated.");
        } catch (Throwable $e) {
            flash('danger', 'Could not update section (duplicate name/year in the same grade level).');
        }
        redirect('admin/academics');
    }

    public function assignStudent(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $sectionId = (int) ($_POST['section_id'] ?? 0);
        $pdo = db();

        $stuChk = $pdo->prepare("SELECT id, full_name FROM users WHERE id = ? AND role = 'student' LIMIT 1");
        $stuChk->execute([$studentId]);
        $student = $stuChk->fetch();

        $secChk = $pdo->prepare('SELECT id, name FROM sections WHERE id = ? AND is_active = 1 LIMIT 1');
        $secChk->execute([$sectionId]);
        $section = $secChk->fetch();

        if (!$student || !$section) {
            flash('danger', 'Please select a valid active student and section.');
            redirect('admin/academics');
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE student_enrollments SET status = 'transferred' WHERE student_id = ? AND status = 'active'")
                ->execute([$studentId]);
            $pdo->prepare("INSERT INTO student_enrollments (student_id, section_id, status) VALUES (?, ?, 'active')")
                ->execute([$studentId, $sectionId]);
            $pdo->commit();
            flash('success', $student['full_name'] . ' assigned to section ' . $section['name'] . '.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('danger', 'Failed to update student enrollment.');
        }

        redirect('admin/academics');
    }

    public function assignTeacher(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $teacherId = (int) ($_POST['teacher_id'] ?? 0);
        $sectionId = (int) ($_POST['section_id'] ?? 0);
        $pdo = db();

        $tChk = $pdo->prepare("SELECT id, full_name FROM users WHERE id = ? AND role = 'teacher' LIMIT 1");
        $tChk->execute([$teacherId]);
        $teacher = $tChk->fetch();

        $sChk = $pdo->prepare('SELECT id, name FROM sections WHERE id = ? AND is_active = 1 LIMIT 1');
        $sChk->execute([$sectionId]);
        $section = $sChk->fetch();

        if (!$teacher || !$section) {
            flash('danger', 'Please select a valid active teacher and section.');
            redirect('admin/academics');
        }

        $pdo->prepare('INSERT IGNORE INTO teacher_assignments (teacher_id, section_id) VALUES (?, ?)')
            ->execute([$teacherId, $sectionId]);
        flash('success', $teacher['full_name'] . ' assigned to section ' . $section['name'] . '.');
        redirect('admin/academics');
    }

    public function removeTeacherAssignment(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $assignId = (int) ($_POST['assignment_id'] ?? 0);
        db()->prepare('DELETE FROM teacher_assignments WHERE id = ?')->execute([$assignId]);
        flash('info', 'Teacher section assignment removed.');
        redirect('admin/academics');
    }

    public function content(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $pdo = db();

        $modules = $pdo->query('SELECT * FROM modules ORDER BY module_number ASC')->fetchAll();
        $lessons = $pdo->query('SELECT id, module_id, lesson_number, title, estimated_minutes, is_published FROM lessons ORDER BY module_id ASC, lesson_number ASC')->fetchAll();
        $activities = $pdo->query('SELECT id, module_id, title, activity_type FROM activities')->fetchAll();
        $assessments = $pdo->query(
            'SELECT a.*, (SELECT COUNT(*) FROM assessment_questions aq WHERE aq.assessment_id = a.id AND aq.is_active = 1) AS active_questions
             FROM assessments a'
        )->fetchAll();

        $lessonsByMod = [];
        foreach ($lessons as $l) {
            $lessonsByMod[(int) $l['module_id']][] = $l;
        }
        $actByMod = [];
        foreach ($activities as $a) {
            $actByMod[(int) $a['module_id']] = $a;
        }
        $assByMod = [];
        foreach ($assessments as $as) {
            $assByMod[(int) $as['module_id']] = $as;
        }

        view('admin/content', [
            'pageTitle' => 'Learning Content Management',
            'modules' => $modules,
            'lessonsByMod' => $lessonsByMod,
            'actByMod' => $actByMod,
            'assByMod' => $assByMod,
        ], 'dashboard');
    }

    public function editModuleForm(string $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $mid = (int) $id;
        $stmt = db()->prepare('SELECT * FROM modules WHERE id = ? LIMIT 1');
        $stmt->execute([$mid]);
        $mod = $stmt->fetch();
        if (!$mod) {
            abort_error(404);
        }

        $resStmt = db()->prepare('SELECT * FROM learning_resources WHERE module_id = ? ORDER BY id ASC');
        $resStmt->execute([$mid]);
        $resources = $resStmt->fetchAll();

        view('admin/content_module_edit', [
            'pageTitle' => 'Edit Module ' . $mod['module_number'],
            'module' => $mod,
            'resources' => $resources,
        ], 'dashboard');
    }

    public function updateModule(string $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $mid = (int) $id;
        $title = trim((string) ($_POST['title'] ?? ''));
        $subtitle = trim((string) ($_POST['subtitle'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));

        if ($title === '' || $subtitle === '' || $description === '') {
            flash('danger', 'Module title, subtitle, and description are required.');
            redirect('admin/content/modules/' . $mid);
        }

        db()->prepare('UPDATE modules SET title = ?, subtitle = ?, description = ? WHERE id = ?')
            ->execute([$title, $subtitle, $description, $mid]);

        if (!empty($_POST['new_resource_title']) && !empty($_POST['new_resource_content'])) {
            db()->prepare('INSERT INTO learning_resources (module_id, title, resource_type, content) VALUES (?, ?, ?, ?)')
                ->execute([
                    $mid,
                    trim((string) $_POST['new_resource_title']),
                    trim((string) ($_POST['new_resource_type'] ?? 'Study Guide')) ?: 'Study Guide',
                    trim((string) $_POST['new_resource_content']),
                ]);
        }

        flash('success', 'Module details updated.');
        ProgressService::clearCache();
        redirect('admin/content/modules/' . $mid);
    }

    public function editLessonForm(string $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $lid = (int) $id;
        $stmt = db()->prepare(
            'SELECT l.*, m.module_number, m.title AS module_title
             FROM lessons l
             INNER JOIN modules m ON m.id = l.module_id
             WHERE l.id = ? LIMIT 1'
        );
        $stmt->execute([$lid]);
        $lesson = $stmt->fetch();
        if (!$lesson) {
            abort_error(404);
        }

        view('admin/content_lesson_edit', [
            'pageTitle' => 'Edit Lesson — M' . $lesson['module_number'] . 'L' . $lesson['lesson_number'],
            'lesson' => $lesson,
        ], 'dashboard');
    }

    public function updateLesson(string $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $lid = (int) $id;

        $fields = [
            'title', 'introduction', 'learning_objectives', 'main_discussion',
            'key_concepts', 'examples', 'academic_applications', 'practical_demonstration', 'important_takeaways',
        ];
        foreach ($fields as $f) {
            if (trim((string) ($_POST[$f] ?? '')) === '') {
                flash('danger', 'All required lesson sections must remain populated.');
                redirect('admin/content/lessons/' . $lid);
            }
        }

        $upd = db()->prepare(
            'UPDATE lessons
             SET title = ?, introduction = ?, learning_objectives = ?, main_discussion = ?,
                 key_concepts = ?, examples = ?, academic_applications = ?, practical_demonstration = ?,
                 important_takeaways = ?, estimated_minutes = ?
             WHERE id = ?'
        );
        $upd->execute([
            trim((string) $_POST['title']),
            trim((string) $_POST['introduction']),
            trim((string) $_POST['learning_objectives']),
            trim((string) $_POST['main_discussion']),
            trim((string) $_POST['key_concepts']),
            trim((string) $_POST['examples']),
            trim((string) $_POST['academic_applications']),
            trim((string) $_POST['practical_demonstration']),
            trim((string) $_POST['important_takeaways']),
            max(5, (int) ($_POST['estimated_minutes'] ?? 20)),
            $lid,
        ]);

        flash('success', 'Lesson content updated successfully.');
        ProgressService::clearCache();
        redirect('admin/content/lessons/' . $lid);
    }

    public function editActivityForm(string $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $aid = (int) $id;
        $stmt = db()->prepare(
            'SELECT a.*, m.module_number, m.title AS module_title
             FROM activities a
             INNER JOIN modules m ON m.id = a.module_id
             WHERE a.id = ? LIMIT 1'
        );
        $stmt->execute([$aid]);
        $activity = $stmt->fetch();
        if (!$activity) {
            abort_error(404);
        }

        view('admin/content_activity_edit', [
            'pageTitle' => 'Edit Practical Activity — Module ' . $activity['module_number'],
            'activity' => $activity,
        ], 'dashboard');
    }

    public function updateActivity(string $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $aid = (int) $id;
        $title = trim((string) ($_POST['title'] ?? ''));
        $instructions = trim((string) ($_POST['instructions'] ?? ''));
        $reflection = trim((string) ($_POST['reflection_prompt'] ?? ''));
        $rubric = trim((string) ($_POST['rubric_notes'] ?? ''));

        if ($title === '' || $instructions === '' || $reflection === '') {
            flash('danger', 'Title, instructions, and reflection prompt are required.');
            redirect('admin/content/activities/' . $aid);
        }

        db()->prepare('UPDATE activities SET title = ?, instructions = ?, reflection_prompt = ?, rubric_notes = ? WHERE id = ?')
            ->execute([$title, $instructions, $reflection, $rubric, $aid]);
        flash('success', 'Practical activity updated.');
        ProgressService::clearCache();
        redirect('admin/content/activities/' . $aid);
    }

    public function manageAssessment(string $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $aid = (int) $id;
        $pdo = db();

        $stmt = $pdo->prepare(
            'SELECT a.*, m.module_number, m.title AS module_title
             FROM assessments a
             INNER JOIN modules m ON m.id = a.module_id
             WHERE a.id = ? LIMIT 1'
        );
        $stmt->execute([$aid]);
        $assessment = $stmt->fetch();
        if (!$assessment) {
            abort_error(404);
        }

        $qStmt = $pdo->prepare('SELECT * FROM assessment_questions WHERE assessment_id = ? ORDER BY id DESC');
        $qStmt->execute([$aid]);
        $questions = $qStmt->fetchAll();

        view('admin/content_assessment', [
            'pageTitle' => 'Manage Assessment Bank — Module ' . $assessment['module_number'],
            'assessment' => $assessment,
            'questions' => $questions,
        ], 'dashboard');
    }

    public function updateAssessment(string $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $aid = (int) $id;
        $title = trim((string) ($_POST['title'] ?? ''));
        $instructions = trim((string) ($_POST['instructions'] ?? ''));
        $questionCount = max(1, min(20, (int) ($_POST['question_count'] ?? 10)));
        $passingScore = max(50, min(100, (float) ($_POST['passing_score'] ?? 70)));

        if ($title === '' || $instructions === '') {
            flash('danger', 'Assessment title and instructions are required.');
            redirect('admin/content/assessments/' . $aid);
        }

        db()->prepare('UPDATE assessments SET title = ?, instructions = ?, question_count = ?, passing_score = ? WHERE id = ?')
            ->execute([$title, $instructions, $questionCount, $passingScore, $aid]);
        flash('success', 'Assessment configuration updated.');
        ProgressService::clearCache();
        redirect('admin/content/assessments/' . $aid);
    }

    public function addAssessmentQuestion(string $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $aid = (int) $id;

        $qType = (string) ($_POST['question_type'] ?? 'multiple_choice');
        $topic = trim((string) ($_POST['topic_label'] ?? 'General AI Literacy'));
        $qText = trim((string) ($_POST['question_text'] ?? ''));
        $correct = trim((string) ($_POST['correct_answer'] ?? ''));
        $explanation = trim((string) ($_POST['explanation'] ?? ''));

        if (!in_array($qType, ['multiple_choice', 'true_false', 'identification', 'scenario'], true)) {
            $qType = 'multiple_choice';
        }
        if ($qText === '' || $correct === '' || $explanation === '') {
            flash('danger', 'Question text, correct answer, and explanation are required.');
            redirect('admin/content/assessments/' . $aid);
        }

        $options = [];
        $accepted = [];
        if ($qType === 'true_false') {
            $options = ['True', 'False'];
            if (!in_array($correct, ['True', 'False'], true)) {
                $correct = 'True';
            }
        } elseif ($qType === 'identification') {
            $rawVariants = explode(',', (string) ($_POST['accepted_variants'] ?? ''));
            $accepted = array_values(array_filter(array_map('trim', $rawVariants)));
            if (!in_array(mb_strtolower($correct), array_map('mb_strtolower', $accepted), true)) {
                $accepted[] = mb_strtolower($correct);
            }
        } else {
            $rawOptions = explode("\n", str_replace("\r\n", "\n", (string) ($_POST['options_text'] ?? '')));
            $options = array_values(array_filter(array_map('trim', $rawOptions)));
            if (!in_array($correct, $options, true)) {
                $options[] = $correct;
            }
            if (count($options) < 2) {
                flash('danger', 'Provide at least two answer choices for multiple-choice or scenario questions.');
                redirect('admin/content/assessments/' . $aid);
            }
        }

        $ins = db()->prepare(
            'INSERT INTO assessment_questions (assessment_id, question_type, topic_label, question_text, options_json, correct_answer, accepted_answers_json, explanation, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)'
        );
        $ins->execute([
            $aid,
            $qType,
            $topic !== '' ? $topic : 'General AI Literacy',
            $qText,
            json_encode($options, JSON_UNESCAPED_UNICODE),
            $correct,
            json_encode($accepted, JSON_UNESCAPED_UNICODE),
            $explanation,
        ]);

        flash('success', 'Question added to module assessment bank.');
        ProgressService::clearCache();
        redirect('admin/content/assessments/' . $aid);
    }

    public function toggleAssessmentQuestion(string $qid): void
    {
        AuthMiddleware::requireRole(['admin']);
        $id = (int) $qid;
        $stmt = db()->prepare('SELECT id, assessment_id, is_active FROM assessment_questions WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $q = $stmt->fetch();
        if (!$q) {
            abort_error(404);
        }

        $next = (int) $q['is_active'] === 1 ? 0 : 1;
        db()->prepare('UPDATE assessment_questions SET is_active = ? WHERE id = ?')->execute([$next, $id]);
        flash('info', 'Question status updated.');
        ProgressService::clearCache();
        redirect('admin/content/assessments/' . $q['assessment_id']);
    }

    public function deleteAssessmentQuestion(string $qid): void
    {
        AuthMiddleware::requireRole(['admin']);
        $id = (int) $qid;
        $stmt = db()->prepare('SELECT id, assessment_id FROM assessment_questions WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $q = $stmt->fetch();
        if (!$q) {
            abort_error(404);
        }

        $usedStmt = db()->prepare('SELECT COUNT(*) FROM assessment_answers WHERE question_id = ?');
        $usedStmt->execute([$id]);
        if ((int) $usedStmt->fetchColumn() > 0) {
            db()->prepare('UPDATE assessment_questions SET is_active = 0 WHERE id = ?')->execute([$id]);
            flash('warning', 'This question already appears in past student attempts, so it was deactivated rather than deleted to preserve history.');
        } else {
            db()->prepare('DELETE FROM assessment_questions WHERE id = ?')->execute([$id]);
            flash('success', 'Question removed from bank.');
        }

        ProgressService::clearCache();
        redirect('admin/content/assessments/' . $q['assessment_id']);
    }

    public function reviews(): void
    {
        $user = AuthMiddleware::requireRole(['admin']);
        $statusFilter = isset($_GET['status']) ? (string) $_GET['status'] : 'all';
        $sectionFilter = isset($_GET['section_id']) && $_GET['section_id'] !== '' ? (int) $_GET['section_id'] : null;

        $sections = db()->query(
            'SELECT s.id, s.name, gl.name AS grade_name
             FROM sections s
             INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE s.is_active = 1
             ORDER BY gl.sort_order ASC, s.name ASC'
        )->fetchAll();

        $service = new ActivityService();
        $submissions = $service->getReviewQueue($user, $statusFilter, $sectionFilter);

        view('teacher/reviews', [
            'pageTitle' => 'All Activity Reviews (Admin)',
            'submissions' => $submissions,
            'assignedSections' => $sections,
            'statusFilter' => $statusFilter,
            'sectionFilter' => $sectionFilter,
            'reviewBasePath' => 'admin/reviews',
        ], 'dashboard');
    }

    public function reviewDetail(string $submissionId): void
    {
        $user = AuthMiddleware::requireRole(['admin']);
        $service = new ActivityService();
        $detail = $service->getSubmissionDetailForReviewer((int) $submissionId, $user);
        if (!$detail) {
            abort_error(404);
        }

        view('teacher/review_detail', [
            'pageTitle' => 'Resolve Activity Submission — ' . $detail['submission']['student_name'],
            'detail' => $detail,
            'reviewBasePath' => 'admin/reviews',
        ], 'dashboard');
    }

    public function submitReview(string $submissionId): void
    {
        $user = AuthMiddleware::requireRole(['admin']);
        $sid = (int) $submissionId;
        $rubric = isset($_POST['rubric']) && is_array($_POST['rubric']) ? $_POST['rubric'] : [];
        $service = new ActivityService();
        $res = $service->submitReview($sid, $user, (string) ($_POST['decision'] ?? ''), (string) ($_POST['feedback'] ?? ''), $rubric);

        if (!$res['ok']) {
            flash('danger', $res['error'] ?? 'Could not save review.');
        } else {
            flash('success', 'Activity review decision recorded.');
        }
        redirect('admin/reviews/' . $sid);
    }

    public function settings(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $pdo = db();
        $rows = $pdo->query('SELECT * FROM platform_settings ORDER BY setting_key ASC')->fetchAll();
        $settings = [];
        foreach ($rows as $r) {
            $settings[$r['setting_key']] = $r;
        }

        $aiProvider = AIProviderFactory::make();
        $securityStats = [
            'failed_logins' => (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action_type = 'login_failed'")->fetchColumn(),
            'rate_limits' => (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action_type = 'rate_limit_exceeded'")->fetchColumn(),
            'token_blocks' => (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action_type IN ('jwt_invalid', 'jwt_mismatch', 'session_hijack_blocked')")->fetchColumn(),
            'active_rate_buckets' => (int) $pdo->query('SELECT COUNT(*) FROM rate_limits')->fetchColumn(),
        ];

        view('admin/settings', [
            'pageTitle' => 'Platform Settings',
            'settings' => $settings,
            'aiProviderName' => $aiProvider->getProviderName(),
            'aiConfigured' => $aiProvider->isConfigured(),
            'securityStats' => $securityStats,
        ], 'dashboard');
    }

    public function updateSettings(): void
    {
        $admin = AuthMiddleware::requireRole(['admin']);
        $allowedKeys = ['platform_name', 'platform_tagline', 'institution_name', 'current_school_year', 'passing_score_percent'];
        $upd = db()->prepare('UPDATE platform_settings SET setting_value = ?, updated_by = ? WHERE setting_key = ?');

        foreach ($allowedKeys as $key) {
            if (isset($_POST[$key])) {
                $val = trim((string) $_POST[$key]);
                if ($val !== '') {
                    $upd->execute([$val, (int) $admin['id'], $key]);
                }
            }
        }

        flash('success', 'Platform settings updated.');
        redirect('admin/settings');
    }

    public function bulkImportUsers(): void
    {
        $admin = AuthMiddleware::requireRole(['admin']);
        $rawText = '';

        if (!empty($_FILES['csv_file']['tmp_name']) && is_uploaded_file($_FILES['csv_file']['tmp_name'])) {
            $rawText = (string) file_get_contents($_FILES['csv_file']['tmp_name']);
        } else {
            $rawText = (string) ($_POST['csv_text'] ?? '');
        }

        // Strip UTF-8 Byte Order Mark (BOM) if present from Excel CSV export
        $rawText = preg_replace('/^\xEF\xBB\xBF/', '', trim($rawText)) ?? '';

        if ($rawText === '') {
            flash('danger', 'Please upload a CSV file or paste at least one student CSV line (full_name,username,section_name).');
            redirect('admin/users');
        }

        $defaultSectionId = !empty($_POST['default_section_id']) ? (int) $_POST['default_section_id'] : null;
        $secRows = db()->query(
            'SELECT s.id, s.name, gl.name AS grade_name FROM sections s INNER JOIN grade_levels gl ON gl.id = s.grade_level_id WHERE s.is_active = 1'
        )->fetchAll();
        $sectionLookup = [];
        $sectionLabelById = [];
        foreach ($secRows as $sr) {
            $sid = (int) $sr['id'];
            $label = $sr['grade_name'] . ' ' . $sr['name'];
            $sectionLabelById[$sid] = $label;
            $sectionLookup[strtolower(trim((string) $sr['name']))] = $sid;
            $sectionLookup[strtolower(trim($label))] = $sid;
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($rawText)) ?: [];
        $auth = new AuthService();
        $created = [];
        $skipped = [];

        foreach ($lines as $idx => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $cols = array_map('trim', str_getcsv($line));
            $fullName = $cols[0] ?? '';
            $username = $cols[1] ?? '';
            $secCell = strtolower($cols[2] ?? '');

            if ($idx === 0 && in_array(strtolower($fullName), ['full_name', 'fullname', 'name', 'student_name'], true)) {
                continue;
            }

            if ($fullName === '' || $username === '') {
                $skipped[] = 'Row ' . ($idx + 1) . ': missing full_name or username';
                continue;
            }

            $sectionId = $secCell !== '' && isset($sectionLookup[$secCell]) ? $sectionLookup[$secCell] : $defaultSectionId;
            $res = $auth->createUser([
                'full_name' => $fullName,
                'username' => $username,
                'role' => 'student',
                'section_id' => $sectionId,
                'status' => 'active',
            ], (int) $admin['id'], true);

            if ($res['ok']) {
                $created[] = [
                    'full_name' => $fullName,
                    'username' => $username,
                    'role' => 'student',
                    'section' => $sectionId && isset($sectionLabelById[$sectionId]) ? $sectionLabelById[$sectionId] : 'Unassigned',
                    'temp_password' => $res['temp_password'],
                ];
            } else {
                $skipped[] = $username . ' (' . ($res['error'] ?? 'error') . ')';
            }
        }

        if ($created !== []) {
            $_SESSION['_batch_credentials'] = $created;
        }

        AuditService::log((int) $admin['id'], 'bulk_csv_import', 'Bulk CSV imported ' . count($created) . ' student account(s)', [
            'created_count' => count($created),
            'skipped_count' => count($skipped),
        ]);

        if ($created === []) {
            flash('danger', 'No accounts were created. ' . implode('; ', array_slice($skipped, 0, 4)));
            redirect('admin/users');
        }

        $msg = 'Imported ' . count($created) . ' student account(s). Open Printable Credential Slips to print temporary passwords.';
        if ($skipped !== []) {
            $msg .= ' Skipped ' . count($skipped) . ': ' . implode('; ', array_slice($skipped, 0, 3));
        }
        flash('success', $msg);
        redirect('admin/users/credentials-print');
    }

    public function printCredentials(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $credentials = $_SESSION['_batch_credentials'] ?? [];

        view('admin/credentials_print', [
            'pageTitle' => 'Printable Credential Slips',
            'credentials' => $credentials,
        ], 'dashboard');
    }

    public function auditLogs(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $actionFilter = (string) ($_GET['action'] ?? 'all');
        $search = trim((string) ($_GET['q'] ?? ''));

        $audit = new AuditService();
        view('admin/audit_logs', [
            'pageTitle' => 'Platform Audit Log',
            'logs' => $audit->getLogs($actionFilter, $search, 150),
            'actionTypes' => $audit->getActionTypes(),
            'actionFilter' => $actionFilter,
            'search' => $search,
        ], 'dashboard');
    }

    public function populateDemoData(): void
    {
        $admin = AuthMiddleware::requireRole(['admin']);
        $service = new DemoDataService();
        $res = $service->populateDefenseData((int) $admin['id']);

        if (!$res['ok']) {
            flash('danger', $res['error'] ?? 'Failed to populate sample defense data.');
        } else {
            AuditService::log((int) $admin['id'], 'demo_data_populated', 'Populated 10 sample CMDI defense student records', $res);
            flash('success', "Sample defense dataset ready: {$res['total_demo_students']} students populated across Grade 11 & 12 sections with Pre/Post surveys, submissions, and assessment attempts.");
        }
        redirect('admin/dashboard');
    }

    public function resetDemoData(): void
    {
        $admin = AuthMiddleware::requireRole(['admin']);
        $service = new DemoDataService();
        $deleted = $service->resetDefenseData((int) $admin['id']);
        AuditService::log((int) $admin['id'], 'demo_data_reset', "Removed {$deleted} sample defense student account(s)", [
            'deleted_count' => $deleted,
        ]);

        flash('info', "Reset complete: removed {$deleted} sample defense student account(s). Real campus accounts were preserved.");
        redirect('admin/dashboard');
    }
}

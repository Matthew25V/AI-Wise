<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Generates PDF-only institutional reports from real database records with strict role/section scoping.
 */
class ReportService
{
    public const REPORT_TYPES = [
        'student_progress' => 'Student Learning Progress Report',
        'grade_summary' => 'Grade-Level Progress Summary',
        'section_progress' => 'Section Learning Progress Report',
        'module_completion' => 'Module Completion Report',
        'assessment_results' => 'Assessment Results Report',
        'activity_status' => 'Student Activity Review Status Report',
        'research_survey' => 'Pre vs. Post Research & Learning Engagement Summary Report',
    ];

    private ProgressService $progress;

    public function __construct(?ProgressService $progress = null)
    {
        $this->progress = $progress ?? new ProgressService();
    }

    /**
     * Generate raw PDF binary string for the requested report and filters.
     * Enforces teacher section scoping at the backend level.
     */
    public function generateReportPdf(array $actor, string $reportType, array $filters = []): array
    {
        if (!in_array($actor['role'], ['admin', 'teacher'], true)) {
            abort_error(403, 'Students cannot generate institutional reports.');
        }

        if (!array_key_exists($reportType, self::REPORT_TYPES)) {
            abort_error(404, 'Unknown report type.');
        }

        $pdo = db();
        $isTeacher = $actor['role'] === 'teacher';
        $allowedSectionIds = [];

        if ($isTeacher) {
            $sStmt = $pdo->prepare('SELECT section_id FROM teacher_assignments WHERE teacher_id = ?');
            $sStmt->execute([(int) $actor['id']]);
            $allowedSectionIds = array_map('intval', $sStmt->fetchAll(PDO::FETCH_COLUMN));
        }

        $sectionId = isset($filters['section_id']) && $filters['section_id'] !== '' ? (int) $filters['section_id'] : null;
        $gradeLevelId = isset($filters['grade_level_id']) && $filters['grade_level_id'] !== '' ? (int) $filters['grade_level_id'] : null;
        $studentId = isset($filters['student_id']) && $filters['student_id'] !== '' ? (int) $filters['student_id'] : null;

        if ($isTeacher) {
            if ($sectionId !== null && !in_array($sectionId, $allowedSectionIds, true)) {
                abort_error(403, 'You cannot generate reports for sections not assigned to you.');
            }
            if ($studentId !== null) {
                $stuSecStmt = $pdo->prepare("SELECT section_id FROM student_enrollments WHERE student_id = ? AND status = 'active' LIMIT 1");
                $stuSecStmt->execute([$studentId]);
                $stuSec = (int) $stuSecStmt->fetchColumn();
                if ($stuSec <= 0 || !in_array($stuSec, $allowedSectionIds, true)) {
                    abort_error(403, 'You cannot generate a report for a student outside your assigned sections.');
                }
            }
        }

        $institution = get_setting('institution_name', 'CARD MRI Development Institute (CMDI), Bay 2 Campus');
        $meta = 'Generated: ' . date('Y-m-d H:i') . '  |  By: ' . $actor['full_name'];
        $title = self::REPORT_TYPES[$reportType];
        $subtitle = $isTeacher ? 'Teacher Scope (Assigned Sections)' : 'Administrator Scope';

        $pdf = new PdfBuilder($title, $subtitle, $institution, $meta, true);

        match ($reportType) {
            'student_progress' => $this->buildStudentProgressReport($pdf, $isTeacher, $allowedSectionIds, $gradeLevelId, $sectionId, $studentId),
            'grade_summary' => $this->buildGradeSummaryReport($pdf, $isTeacher, $allowedSectionIds, $gradeLevelId),
            'section_progress' => $this->buildSectionProgressReport($pdf, $isTeacher, $allowedSectionIds, $gradeLevelId, $sectionId),
            'module_completion' => $this->buildModuleCompletionReport($pdf, $isTeacher, $allowedSectionIds, $gradeLevelId, $sectionId),
            'assessment_results' => $this->buildAssessmentResultsReport($pdf, $isTeacher, $allowedSectionIds, $gradeLevelId, $sectionId, $studentId),
            'activity_status' => $this->buildActivityStatusReport($pdf, $isTeacher, $allowedSectionIds, $gradeLevelId, $sectionId),
            'research_survey' => $this->buildResearchSurveyReport($pdf, $isTeacher, $allowedSectionIds, $sectionId),
        };

        $filename = 'aiwise_' . $reportType . '_' . date('Ymd_His') . '.pdf';
        return [
            'filename' => $filename,
            'content' => $pdf->output(),
        ];
    }

    private function fetchScopedStudents(bool $isTeacher, array $allowedSectionIds, ?int $gradeLevelId, ?int $sectionId, ?int $studentId = null): array
    {
        if ($isTeacher && $allowedSectionIds === []) {
            return [];
        }

        $sql = "SELECT u.id, u.username, u.full_name, u.status,
                       s.id AS section_id, s.name AS section_name, s.school_year,
                       gl.id AS grade_level_id, gl.name AS grade_name
                FROM users u
                LEFT JOIN student_enrollments se ON se.student_id = u.id AND se.status = 'active'
                LEFT JOIN sections s ON s.id = se.section_id
                LEFT JOIN grade_levels gl ON gl.id = s.grade_level_id
                WHERE u.role = 'student'";
        $params = [];

        if ($isTeacher) {
            $in = implode(',', array_fill(0, count($allowedSectionIds), '?'));
            $sql .= " AND se.section_id IN ($in)";
            $params = array_merge($params, $allowedSectionIds);
        }
        if ($gradeLevelId !== null) {
            $sql .= ' AND gl.id = ?';
            $params[] = $gradeLevelId;
        }
        if ($sectionId !== null) {
            $sql .= ' AND s.id = ?';
            $params[] = $sectionId;
        }
        if ($studentId !== null) {
            $sql .= ' AND u.id = ?';
            $params[] = $studentId;
        }

        $sql .= ' ORDER BY gl.sort_order ASC, s.name ASC, u.full_name ASC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function buildStudentProgressReport(PdfBuilder $pdf, bool $isTeacher, array $allowedSectionIds, ?int $gradeLevelId, ?int $sectionId, ?int $studentId): void
    {
        $students = $this->fetchScopedStudents($isTeacher, $allowedSectionIds, $gradeLevelId, $sectionId, $studentId);
        $rows = [];
        $sumProgress = 0.0;
        $totalModulesCompleted = 0;
        $lastState = null;

        foreach ($students as $stu) {
            $state = $this->progress->getStudentCurriculumState((int) $stu['id']);
            $lastState = $state;
            $sumProgress += $state['overall_percent'];
            $totalModulesCompleted += $state['completed_modules'];

            $approvedActs = 0;
            $passedAssess = 0;
            foreach ($state['modules'] as $m) {
                if ($m['activity_approved']) {
                    $approvedActs++;
                }
                if ($m['assessment_passed']) {
                    $passedAssess++;
                }
            }

            $rows[] = [
                $stu['full_name'] . ' (@' . $stu['username'] . ')',
                trim(($stu['grade_name'] ?? 'Unassigned') . ' ' . ($stu['section_name'] ?? '')),
                $state['completed_lessons'] . ' / ' . $state['total_lessons'],
                $approvedActs . ' / ' . $state['total_modules'],
                $passedAssess . ' / ' . $state['total_modules'],
                $state['completed_modules'] . ' / ' . $state['total_modules'],
                $state['current_module'] ? ('M' . $state['current_module']['module_number'] . ': ' . $state['current_module']['title']) : 'Completed',
                number_format($state['overall_percent'], 1) . '%',
            ];
        }

        $avg = count($students) > 0 ? round($sumProgress / count($students), 1) : 0.0;
        $pdf->addSummaryCards([
            ['label' => 'Students Included', 'value' => (string) count($students)],
            ['label' => 'Average Progress', 'value' => number_format($avg, 1) . '%'],
            ['label' => 'Modules Completed', 'value' => (string) $totalModulesCompleted],
        ]);

        $pdf->addSectionTitle('Individual Student Progress Summary');
        $pdf->addTable(
            ['Student', 'Grade & Section', 'Lessons', 'Activities Approved', 'Assessments Passed', 'Modules Done', 'Current Module', 'Progress'],
            $rows,
            [0.20, 0.14, 0.09, 0.11, 0.11, 0.09, 0.17, 0.09]
        );

        if (count($students) === 1 && $lastState !== null) {
            $singleState = $lastState;
            $modRows = [];
            foreach ($singleState['modules'] as $m) {
                $modRows[] = [
                    'Module ' . $m['module_number'] . ': ' . $m['title'],
                    ucfirst(str_replace('_', ' ', $m['status'])),
                    $m['lessons_completed'] . ' / ' . $m['lessons_total'],
                    ucfirst(str_replace('_', ' ', $m['activity_status'])),
                    $m['assessment_best_score'] !== null ? (number_format($m['assessment_best_score'], 1) . '% (' . ($m['assessment_passed'] ? 'Passed' : 'Not Passed') . ')') : 'No attempts',
                ];
            }
            $pdf->addSectionTitle('Per-Module Breakdown for ' . $students[0]['full_name']);
            $pdf->addTable(
                ['Module', 'Status', 'Lessons', 'Activity Status', 'Best Assessment Score'],
                $modRows,
                [0.32, 0.14, 0.12, 0.18, 0.24]
            );
        }
    }

    private function buildGradeSummaryReport(PdfBuilder $pdf, bool $isTeacher, array $allowedSectionIds, ?int $gradeLevelId): void
    {
        $sql = 'SELECT * FROM grade_levels WHERE is_active = 1';
        $params = [];
        if ($gradeLevelId !== null) {
            $sql .= ' AND id = ?';
            $params[] = $gradeLevelId;
        }
        $sql .= ' ORDER BY sort_order ASC';
        $gStmt = db()->prepare($sql);
        $gStmt->execute($params);
        $grades = $gStmt->fetchAll();

        $rows = [];
        $totalEnrolled = 0;
        foreach ($grades as $g) {
            $gid = (int) $g['id'];
            $secSql = 'SELECT COUNT(*) FROM sections WHERE grade_level_id = ? AND is_active = 1';
            $secParams = [$gid];
            if ($isTeacher) {
                if ($allowedSectionIds === []) {
                    $secCount = 0;
                } else {
                    $in = implode(',', array_fill(0, count($allowedSectionIds), '?'));
                    $secSql .= " AND id IN ($in)";
                    $secParams = array_merge($secParams, $allowedSectionIds);
                    $sC = db()->prepare($secSql);
                    $sC->execute($secParams);
                    $secCount = (int) $sC->fetchColumn();
                }
            } else {
                $sC = db()->prepare($secSql);
                $sC->execute($secParams);
                $secCount = (int) $sC->fetchColumn();
            }

            $students = $this->fetchScopedStudents($isTeacher, $allowedSectionIds, $gid, null);
            $totalEnrolled += count($students);
            $sumPct = 0.0;
            $lessonsDone = 0;
            $modulesDone = 0;
            $actsApproved = 0;
            $assessPassed = 0;

            foreach ($students as $stu) {
                $st = $this->progress->getStudentCurriculumState((int) $stu['id']);
                $sumPct += $st['overall_percent'];
                $lessonsDone += $st['completed_lessons'];
                $modulesDone += $st['completed_modules'];
                foreach ($st['modules'] as $m) {
                    if ($m['activity_approved']) {
                        $actsApproved++;
                    }
                    if ($m['assessment_passed']) {
                        $assessPassed++;
                    }
                }
            }

            $avgPct = count($students) > 0 ? round($sumPct / count($students), 1) : 0.0;
            $rows[] = [
                $g['name'] . ' (' . $g['strand'] . ')',
                (string) $secCount,
                (string) count($students),
                number_format($avgPct, 1) . '%',
                (string) $lessonsDone,
                (string) $actsApproved,
                (string) $assessPassed,
                (string) $modulesDone,
            ];
        }

        $pdf->addSummaryCards([
            ['label' => 'Grade Levels', 'value' => (string) count($grades)],
            ['label' => 'Active Students', 'value' => (string) $totalEnrolled],
        ]);
        $pdf->addSectionTitle('Grade-Level Progress Summary');
        $pdf->addTable(
            ['Grade Level', 'Active Sections', 'Enrolled Students', 'Avg Progress', 'Lessons Done', 'Activities Approved', 'Assessments Passed', 'Modules Done'],
            $rows,
            [0.20, 0.11, 0.12, 0.11, 0.11, 0.12, 0.12, 0.11]
        );
    }

    private function buildSectionProgressReport(PdfBuilder $pdf, bool $isTeacher, array $allowedSectionIds, ?int $gradeLevelId, ?int $sectionId): void
    {
        $pdo = db();
        $sql = "SELECT s.*, gl.name AS grade_name,
                       (SELECT GROUP_CONCAT(u.full_name SEPARATOR ', ')
                        FROM teacher_assignments ta
                        INNER JOIN users u ON u.id = ta.teacher_id
                        WHERE ta.section_id = s.id) AS assigned_teachers
                FROM sections s
                INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
                WHERE s.is_active = 1";
        $params = [];

        if ($isTeacher) {
            if ($allowedSectionIds === []) {
                $sections = [];
            } else {
                $in = implode(',', array_fill(0, count($allowedSectionIds), '?'));
                $sql .= " AND s.id IN ($in)";
                $params = array_merge($params, $allowedSectionIds);
            }
        }
        if ($gradeLevelId !== null) {
            $sql .= ' AND gl.id = ?';
            $params[] = $gradeLevelId;
        }
        if ($sectionId !== null) {
            $sql .= ' AND s.id = ?';
            $params[] = $sectionId;
        }

        if (!isset($sections)) {
            $sql .= ' ORDER BY gl.sort_order ASC, s.name ASC';
            $st = $pdo->prepare($sql);
            $st->execute($params);
            $sections = $st->fetchAll();
        }

        $rows = [];
        $totalStudents = 0;
        foreach ($sections as $sec) {
            $secProgress = $this->progress->getSectionStudentsProgress((int) $sec['id']);
            $stuCount = count($secProgress);
            $totalStudents += $stuCount;
            $sumPct = 0.0;
            $modsDone = 0;
            $pendingRev = 0;

            foreach ($secProgress as $entry) {
                $sumPct += $entry['progress']['overall_percent'];
                $modsDone += $entry['progress']['completed_modules'];
                foreach ($entry['progress']['modules'] as $m) {
                    if (in_array($m['activity_status'], ['submitted', 'under_review'], true)) {
                        $pendingRev++;
                    }
                }
            }

            $avg = $stuCount > 0 ? round($sumPct / $stuCount, 1) : 0.0;
            $rows[] = [
                $sec['grade_name'] . ' — ' . $sec['name'],
                $sec['school_year'],
                $sec['assigned_teachers'] ?: 'Unassigned',
                (string) $stuCount,
                number_format($avg, 1) . '%',
                (string) $modsDone,
                (string) $pendingRev,
            ];
        }

        $pdf->addSummaryCards([
            ['label' => 'Sections Covered', 'value' => (string) count($sections)],
            ['label' => 'Total Enrolled Students', 'value' => (string) $totalStudents],
        ]);
        $pdf->addSectionTitle('Section Learning Progress Overview');
        $pdf->addTable(
            ['Section', 'School Year', 'Assigned Teacher(s)', 'Students', 'Avg Progress', 'Modules Completed', 'Pending Reviews'],
            $rows,
            [0.18, 0.11, 0.25, 0.10, 0.12, 0.12, 0.12]
        );
    }

    private function buildModuleCompletionReport(PdfBuilder $pdf, bool $isTeacher, array $allowedSectionIds, ?int $gradeLevelId, ?int $sectionId): void
    {
        $students = $this->fetchScopedStudents($isTeacher, $allowedSectionIds, $gradeLevelId, $sectionId);
        $modules = db()->query('SELECT * FROM modules WHERE is_published = 1 ORDER BY module_number ASC')->fetchAll();

        $stats = [];
        foreach ($modules as $m) {
            $stats[(int) $m['id']] = [
                'label' => 'Module ' . $m['module_number'] . ': ' . $m['title'],
                'unlocked' => 0,
                'lessons_all' => 0,
                'activity_approved' => 0,
                'assessment_passed' => 0,
                'completed' => 0,
            ];
        }

        foreach ($students as $stu) {
            $state = $this->progress->getStudentCurriculumState((int) $stu['id']);
            foreach ($state['modules'] as $m) {
                $mid = (int) $m['id'];
                if (!isset($stats[$mid])) {
                    continue;
                }
                if ($m['is_unlocked']) {
                    $stats[$mid]['unlocked']++;
                }
                if ($m['all_lessons_completed']) {
                    $stats[$mid]['lessons_all']++;
                }
                if ($m['activity_approved']) {
                    $stats[$mid]['activity_approved']++;
                }
                if ($m['assessment_passed']) {
                    $stats[$mid]['assessment_passed']++;
                }
                if ($m['is_completed']) {
                    $stats[$mid]['completed']++;
                }
            }
        }

        $totalStu = count($students);
        $rows = [];
        foreach ($stats as $st) {
            $rate = $totalStu > 0 ? round(($st['completed'] / $totalStu) * 100, 1) : 0.0;
            $rows[] = [
                $st['label'],
                (string) $st['unlocked'],
                (string) $st['lessons_all'],
                (string) $st['activity_approved'],
                (string) $st['assessment_passed'],
                (string) $st['completed'],
                number_format($rate, 1) . '%',
            ];
        }

        $pdf->addSummaryCards([
            ['label' => 'Students Evaluated', 'value' => (string) $totalStu],
            ['label' => 'Published Modules', 'value' => (string) count($modules)],
        ]);
        $pdf->addSectionTitle('Module Completion Breakdown');
        $pdf->addTable(
            ['Module', 'Unlocked', 'All 3 Lessons Done', 'Activity Approved', 'Assessment Passed', 'Fully Completed', 'Completion Rate'],
            $rows,
            [0.34, 0.10, 0.12, 0.11, 0.11, 0.11, 0.11]
        );
    }

    private function buildAssessmentResultsReport(PdfBuilder $pdf, bool $isTeacher, array $allowedSectionIds, ?int $gradeLevelId, ?int $sectionId, ?int $studentId): void
    {
        if ($isTeacher && $allowedSectionIds === []) {
            $attempts = [];
        } else {
            $sql = "SELECT aa.attempt_number, aa.correct_count, aa.total_questions, aa.score_percent, aa.passed, aa.submitted_at,
                           m.module_number, m.title AS module_title,
                           u.full_name AS student_name, u.username,
                           s.name AS section_name, gl.name AS grade_name
                    FROM assessment_attempts aa
                    INNER JOIN assessments a ON a.id = aa.assessment_id
                    INNER JOIN modules m ON m.id = a.module_id
                    INNER JOIN users u ON u.id = aa.student_id
                    LEFT JOIN student_enrollments se ON se.student_id = u.id AND se.status = 'active'
                    LEFT JOIN sections s ON s.id = se.section_id
                    LEFT JOIN grade_levels gl ON gl.id = s.grade_level_id
                    WHERE aa.status = 'submitted'";
            $params = [];

            if ($isTeacher) {
                $in = implode(',', array_fill(0, count($allowedSectionIds), '?'));
                $sql .= " AND se.section_id IN ($in)";
                $params = array_merge($params, $allowedSectionIds);
            }
            if ($gradeLevelId !== null) {
                $sql .= ' AND gl.id = ?';
                $params[] = $gradeLevelId;
            }
            if ($sectionId !== null) {
                $sql .= ' AND s.id = ?';
                $params[] = $sectionId;
            }
            if ($studentId !== null) {
                $sql .= ' AND u.id = ?';
                $params[] = $studentId;
            }
            $sql .= ' ORDER BY aa.submitted_at DESC, aa.id DESC';
            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            $attempts = $stmt->fetchAll();
        }

        $passCount = 0;
        $sumScore = 0.0;
        $rows = [];
        foreach ($attempts as $at) {
            if ((int) $at['passed'] === 1) {
                $passCount++;
            }
            $sumScore += (float) $at['score_percent'];
            $rows[] = [
                (string) $at['submitted_at'],
                $at['student_name'] . ' (@' . $at['username'] . ')',
                trim(($at['grade_name'] ?? '') . ' ' . ($at['section_name'] ?? 'Unassigned')),
                'M' . $at['module_number'] . ': ' . $at['module_title'],
                '#' . $at['attempt_number'],
                $at['correct_count'] . ' / ' . $at['total_questions'],
                number_format((float) $at['score_percent'], 1) . '%',
                (int) $at['passed'] === 1 ? 'PASSED' : 'NOT PASSED',
            ];
        }

        $avgScore = count($attempts) > 0 ? round($sumScore / count($attempts), 1) : 0.0;
        $pdf->addSummaryCards([
            ['label' => 'Submitted Attempts', 'value' => (string) count($attempts)],
            ['label' => 'Passed Attempts', 'value' => (string) $passCount],
            ['label' => 'Average Score', 'value' => number_format($avgScore, 1) . '%'],
        ]);
        $pdf->addSectionTitle('Final Module Assessment Attempts');
        $pdf->addTable(
            ['Submitted At', 'Student', 'Section', 'Module', 'Attempt', 'Items', 'Score', 'Outcome'],
            $rows,
            [0.14, 0.20, 0.13, 0.21, 0.07, 0.08, 0.08, 0.09]
        );
    }

    private function buildActivityStatusReport(PdfBuilder $pdf, bool $isTeacher, array $allowedSectionIds, ?int $gradeLevelId, ?int $sectionId): void
    {
        if ($isTeacher && $allowedSectionIds === []) {
            $subs = [];
        } else {
            $sql = "SELECT sub.version_number, sub.status, sub.submitted_at,
                           a.title AS activity_title, m.module_number,
                           u.full_name AS student_name, u.username,
                           s.name AS section_name, gl.name AS grade_name,
                           (SELECT CONCAT(ru.full_name, ': ', ar.decision)
                            FROM activity_reviews ar
                            INNER JOIN users ru ON ru.id = ar.reviewer_id
                            WHERE ar.submission_id = sub.id
                            ORDER BY ar.reviewed_at DESC, ar.id DESC
                            LIMIT 1) AS latest_review
                    FROM activity_submissions sub
                    INNER JOIN (
                        SELECT activity_id, student_id, MAX(version_number) AS max_ver
                        FROM activity_submissions
                        GROUP BY activity_id, student_id
                    ) latest ON latest.activity_id = sub.activity_id AND latest.student_id = sub.student_id AND latest.max_ver = sub.version_number
                    INNER JOIN activities a ON a.id = sub.activity_id
                    INNER JOIN modules m ON m.id = a.module_id
                    INNER JOIN users u ON u.id = sub.student_id
                    LEFT JOIN student_enrollments se ON se.student_id = u.id AND se.status = 'active'
                    LEFT JOIN sections s ON s.id = se.section_id
                    LEFT JOIN grade_levels gl ON gl.id = s.grade_level_id
                    WHERE u.role = 'student'";
            $params = [];

            if ($isTeacher) {
                $in = implode(',', array_fill(0, count($allowedSectionIds), '?'));
                $sql .= " AND se.section_id IN ($in)";
                $params = array_merge($params, $allowedSectionIds);
            }
            if ($gradeLevelId !== null) {
                $sql .= ' AND gl.id = ?';
                $params[] = $gradeLevelId;
            }
            if ($sectionId !== null) {
                $sql .= ' AND s.id = ?';
                $params[] = $sectionId;
            }
            $sql .= ' ORDER BY m.module_number ASC, u.full_name ASC';
            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            $subs = $stmt->fetchAll();
        }

        $approved = 0;
        $pending = 0;
        $revReq = 0;
        $rows = [];
        foreach ($subs as $sub) {
            if ($sub['status'] === 'approved') {
                $approved++;
            } elseif (in_array($sub['status'], ['submitted', 'under_review'], true)) {
                $pending++;
            } elseif ($sub['status'] === 'revision_requested') {
                $revReq++;
            }

            $rows[] = [
                $sub['student_name'] . ' (@' . $sub['username'] . ')',
                trim(($sub['grade_name'] ?? '') . ' ' . ($sub['section_name'] ?? 'Unassigned')),
                'M' . $sub['module_number'] . ': ' . $sub['activity_title'],
                'v' . $sub['version_number'],
                strtoupper(str_replace('_', ' ', $sub['status'])),
                (string) ($sub['submitted_at'] ?? 'Draft'),
                (string) ($sub['latest_review'] ?? 'Awaiting review'),
            ];
        }

        $pdf->addSummaryCards([
            ['label' => 'Latest Activity Records', 'value' => (string) count($subs)],
            ['label' => 'Pending Review', 'value' => (string) $pending],
            ['label' => 'Revision Requested', 'value' => (string) $revReq],
            ['label' => 'Approved', 'value' => (string) $approved],
        ]);
        $pdf->addSectionTitle('Student Practical Activity Review Status');
        $pdf->addTable(
            ['Student', 'Section', 'Module Activity', 'Ver', 'Status', 'Submitted At', 'Latest Review'],
            $rows,
            [0.19, 0.12, 0.22, 0.05, 0.13, 0.13, 0.16]
        );
    }

    private function buildResearchSurveyReport(PdfBuilder $pdf, bool $isTeacher, array $allowedSectionIds, ?int $sectionId): void
    {
        $surveyService = new SurveyService();
        $scopeIds = null;
        if ($sectionId !== null) {
            $scopeIds = [$sectionId];
        } elseif ($isTeacher) {
            $scopeIds = $allowedSectionIds;
        }

        $analytics = $surveyService->getAggregatedAnalytics($scopeIds);
        $pre = $analytics['pre_means'];
        $post = $analytics['post_means'];

        $pdf->addSummaryCards([
            ['label' => 'Pre-Surveys Submitted', 'value' => (string) $analytics['pre_count']],
            ['label' => 'Post-Surveys Submitted', 'value' => (string) $analytics['post_count']],
            ['label' => 'Post Behavioral Avg', 'value' => number_format($post['behavioral'], 2) . ' / 5.0'],
            ['label' => 'Post AI Literacy Avg', 'value' => number_format($post['literacy'], 1) . '%'],
        ]);

        $pdf->addSectionTitle('Pre vs. Post Research Engagement & Literacy Comparison');
        $compRows = [
            ['Behavioral Learning Engagement (1-5)', number_format($pre['behavioral'], 2), number_format($post['behavioral'], 2), sprintf('%+.2f', $post['behavioral'] - $pre['behavioral'])],
            ['Cognitive Learning Engagement (1-5)', number_format($pre['cognitive'], 2), number_format($post['cognitive'], 2), sprintf('%+.2f', $post['cognitive'] - $pre['cognitive'])],
            ['Emotional Learning Engagement (1-5)', number_format($pre['emotional'], 2), number_format($post['emotional'], 2), sprintf('%+.2f', $post['emotional'] - $pre['emotional'])],
            ['AI Literacy Diagnostic Score (%)', number_format($pre['literacy'], 1) . '%', number_format($post['literacy'], 1) . '%', sprintf('%+.1f%%', $post['literacy'] - $pre['literacy'])],
        ];
        $pdf->addTable(
            ['Research Dimension', 'Pre-Survey Mean', 'Post-Survey Mean', 'Difference'],
            $compRows,
            [0.44, 0.19, 0.19, 0.18]
        );

        $detailRows = [];
        foreach ($analytics['survey_rows'] as $sr) {
            $detailRows[] = [
                $sr['full_name'] . ' (@' . $sr['username'] . ')',
                trim(($sr['grade_name'] ?? '') . ' ' . ($sr['section_name'] ?? 'Unassigned')),
                strtoupper($sr['survey_type']),
                $sr['usage_frequency'],
                $sr['general_average_range'],
                number_format((float) $sr['behavioral_score'], 2) . ' / ' . number_format((float) $sr['cognitive_score'], 2) . ' / ' . number_format((float) $sr['emotional_score'], 2),
                number_format((float) $sr['literacy_score'], 1) . '%',
            ];
        }
        $pdf->addSectionTitle('Individual Student Survey Submissions');
        $pdf->addTable(
            ['Student', 'Section', 'Type', 'AI Usage Freq', 'Gen. Avg', 'Beh / Cog / Emo', 'Literacy'],
            $detailRows,
            [0.21, 0.14, 0.07, 0.16, 0.11, 0.21, 0.10]
        );
    }
}

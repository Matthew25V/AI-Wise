<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Single source of truth for student learning progression, sequential module/lesson unlocking,
 * and database-driven progress calculation.
 *
 * Progress Formula:
 * Each published module has 5 completion milestones:
 *   1. Lesson 1 completed
 *   2. Lesson 2 completed
 *   3. Lesson 3 completed
 *   4. Required practical activity approved by a teacher/admin
 *   5. Final module assessment passed (>= passing_score, default 70%)
 * Overall Progress % = round((completed_milestones / total_milestones) * 100, 1)
 */
class ProgressService
{
    private static ?array $curriculumMetaCache = null;

    /** @var array<int, array<string, mixed>> */
    private static array $studentStateCache = [];

    public static function clearCache(?int $studentId = null): void
    {
        if ($studentId === null) {
            self::$curriculumMetaCache = null;
            self::$studentStateCache = [];
            return;
        }
        unset(self::$studentStateCache[$studentId]);
    }

    /**
     * Load static curriculum metadata once per request to avoid repeated table scans.
     */
    private function getCurriculumMetadata(): array
    {
        if (self::$curriculumMetaCache !== null) {
            return self::$curriculumMetaCache;
        }

        $pdo = db();
        $modules = $pdo->query(
            'SELECT * FROM modules WHERE is_published = 1 ORDER BY module_number ASC'
        )->fetchAll();

        $lessonsRows = $pdo->query(
            'SELECT id, module_id, lesson_number, title, estimated_minutes FROM lessons WHERE is_published = 1 ORDER BY module_id ASC, lesson_number ASC'
        )->fetchAll();
        $lessonsByModule = [];
        foreach ($lessonsRows as $l) {
            $lessonsByModule[(int) $l['module_id']][] = $l;
        }

        $activitiesRows = $pdo->query('SELECT * FROM activities')->fetchAll();
        $activityByModule = [];
        foreach ($activitiesRows as $a) {
            $activityByModule[(int) $a['module_id']] = $a;
        }

        $assessmentsRows = $pdo->query('SELECT * FROM assessments')->fetchAll();
        $assessmentByModule = [];
        foreach ($assessmentsRows as $as) {
            $assessmentByModule[(int) $as['module_id']] = $as;
        }

        self::$curriculumMetaCache = [
            'modules' => $modules,
            'lessonsByModule' => $lessonsByModule,
            'activityByModule' => $activityByModule,
            'assessmentByModule' => $assessmentByModule,
        ];
        return self::$curriculumMetaCache;
    }

    public function getStudentCurriculumState(int $studentId): array
    {
        if (isset(self::$studentStateCache[$studentId])) {
            return self::$studentStateCache[$studentId];
        }

        $pdo = db();
        $meta = $this->getCurriculumMetadata();
        $modules = $meta['modules'];
        $lessonsByModule = $meta['lessonsByModule'];
        $activityByModule = $meta['activityByModule'];
        $assessmentByModule = $meta['assessmentByModule'];

        $progStmt = $pdo->prepare('SELECT lesson_id, status, completed_at FROM lesson_progress WHERE student_id = ?');
        $progStmt->execute([$studentId]);
        $lessonProgressMap = [];
        foreach ($progStmt->fetchAll() as $lp) {
            $lessonProgressMap[(int) $lp['lesson_id']] = $lp;
        }

        $subStmt = $pdo->prepare(
            'SELECT s.*
             FROM activity_submissions s
             INNER JOIN (
                SELECT activity_id, MAX(version_number) AS max_ver
                FROM activity_submissions
                WHERE student_id = ?
                GROUP BY activity_id
             ) latest ON latest.activity_id = s.activity_id AND latest.max_ver = s.version_number
             WHERE s.student_id = ?'
        );
        $subStmt->execute([$studentId, $studentId]);
        $latestSubByActivity = [];
        foreach ($subStmt->fetchAll() as $sub) {
            $latestSubByActivity[(int) $sub['activity_id']] = $sub;
        }

        $attStmt = $pdo->prepare(
            "SELECT assessment_id,
                    COUNT(*) AS attempt_count,
                    MAX(CASE WHEN passed = 1 THEN 1 ELSE 0 END) AS has_passed,
                    MAX(score_percent) AS best_score
             FROM assessment_attempts
             WHERE student_id = ? AND status = 'submitted'
             GROUP BY assessment_id"
        );
        $attStmt->execute([$studentId]);
        $attemptStatsByAssessment = [];
        foreach ($attStmt->fetchAll() as $at) {
            $attemptStatsByAssessment[(int) $at['assessment_id']] = $at;
        }

        $totalLessons = 0;
        $completedLessons = 0;
        $completedModules = 0;
        $totalMilestones = 0;
        $completedMilestones = 0;
        $previousModuleCompleted = true;
        $currentModule = null;
        $stateModules = [];

        foreach ($modules as $mod) {
            $modId = (int) $mod['id'];
            $isUnlocked = $previousModuleCompleted;

            $modLessons = $lessonsByModule[$modId] ?? [];
            $prevLessonDone = true;
            $modLessonsDoneCount = 0;
            $enrichedLessons = [];

            foreach ($modLessons as $les) {
                $lesId = (int) $les['id'];
                $totalLessons++;
                $lp = $lessonProgressMap[$lesId] ?? null;
                $isLessonCompleted = $lp !== null && $lp['status'] === 'completed';

                if ($isLessonCompleted) {
                    $completedLessons++;
                    $modLessonsDoneCount++;
                    $completedMilestones++;
                }

                $lessonStatus = 'locked';
                if ($isLessonCompleted) {
                    $lessonStatus = 'completed';
                } elseif ($isUnlocked && $prevLessonDone) {
                    $lessonStatus = 'available';
                }

                $enrichedLessons[] = [
                    'id' => $lesId,
                    'module_id' => $modId,
                    'lesson_number' => (int) $les['lesson_number'],
                    'title' => $les['title'],
                    'estimated_minutes' => (int) $les['estimated_minutes'],
                    'status' => $lessonStatus,
                    'is_accessible' => $isUnlocked && ($isLessonCompleted || $prevLessonDone),
                    'completed_at' => $lp['completed_at'] ?? null,
                ];

                $prevLessonDone = $isLessonCompleted;
            }

            $allLessonsCompleted = count($modLessons) > 0 && $modLessonsDoneCount === count($modLessons);

            $activity = $activityByModule[$modId] ?? null;
            $latestSub = $activity ? ($latestSubByActivity[(int) $activity['id']] ?? null) : null;
            $activityStatus = $latestSub ? (string) $latestSub['status'] : 'not_started';
            $activityApproved = $activityStatus === 'approved';
            if ($activity !== null && $activityApproved) {
                $completedMilestones++;
            }

            $assessment = $assessmentByModule[$modId] ?? null;
            $attStat = $assessment ? ($attemptStatsByAssessment[(int) $assessment['id']] ?? null) : null;
            $assessmentPassed = $attStat !== null && (int) $attStat['has_passed'] === 1;
            $bestScore = $attStat !== null ? (float) $attStat['best_score'] : null;
            $attemptCount = $attStat !== null ? (int) $attStat['attempt_count'] : 0;
            if ($assessment !== null && $assessmentPassed) {
                $completedMilestones++;
            }

            $totalMilestones += count($modLessons) + ($activity ? 1 : 0) + ($assessment ? 1 : 0);

            $isModuleCompleted = $allLessonsCompleted
                && (!$activity || (int) $activity['is_required'] === 0 || $activityApproved)
                && (!$assessment || $assessmentPassed);

            if ($isModuleCompleted) {
                $completedModules++;
            }

            $hasAnyActivityInMod = $modLessonsDoneCount > 0 || $activityStatus !== 'not_started' || $attemptCount > 0;
            $moduleStatus = 'locked';
            if ($isModuleCompleted) {
                $moduleStatus = 'completed';
            } elseif ($isUnlocked) {
                $moduleStatus = $hasAnyActivityInMod ? 'in_progress' : 'available';
            }

            $entry = [
                'id' => $modId,
                'module_number' => (int) $mod['module_number'],
                'slug' => $mod['slug'],
                'title' => $mod['title'],
                'subtitle' => $mod['subtitle'],
                'description' => $mod['description'],
                'icon_key' => $mod['icon_key'],
                'status' => $moduleStatus,
                'is_unlocked' => $isUnlocked,
                'is_completed' => $isModuleCompleted,
                'lessons' => $enrichedLessons,
                'lessons_completed' => $modLessonsDoneCount,
                'lessons_total' => count($modLessons),
                'all_lessons_completed' => $allLessonsCompleted,
                'activity' => $activity,
                'activity_status' => $activityStatus,
                'activity_submission' => $latestSub,
                'activity_approved' => $activityApproved,
                'assessment' => $assessment,
                'assessment_passed' => $assessmentPassed,
                'assessment_best_score' => $bestScore,
                'assessment_attempts' => $attemptCount,
            ];

            if ($currentModule === null && !$isModuleCompleted && $isUnlocked) {
                $currentModule = $entry;
            }

            $stateModules[] = $entry;
            $previousModuleCompleted = $isModuleCompleted;
        }

        if ($currentModule === null && $stateModules !== []) {
            $currentModule = end($stateModules);
        }

        $overallPercent = $totalMilestones > 0 ? round(($completedMilestones / $totalMilestones) * 100, 1) : 0.0;

        self::$studentStateCache[$studentId] = [
            'modules' => $stateModules,
            'current_module' => $currentModule,
            'total_modules' => count($stateModules),
            'completed_modules' => $completedModules,
            'total_lessons' => $totalLessons,
            'completed_lessons' => $completedLessons,
            'total_milestones' => $totalMilestones,
            'completed_milestones' => $completedMilestones,
            'overall_percent' => $overallPercent,
        ];

        return self::$studentStateCache[$studentId];
    }

    public function getModuleStateForStudent(int $studentId, int $moduleId): ?array
    {
        $state = $this->getStudentCurriculumState($studentId);
        foreach ($state['modules'] as $mod) {
            if ($mod['id'] === $moduleId) {
                return $mod;
            }
        }
        return null;
    }

    public function canAccessModule(int $studentId, int $moduleId): bool
    {
        $mod = $this->getModuleStateForStudent($studentId, $moduleId);
        return $mod !== null && $mod['is_unlocked'];
    }

    public function canAccessLesson(int $studentId, int $lessonId): bool
    {
        $state = $this->getStudentCurriculumState($studentId);
        foreach ($state['modules'] as $mod) {
            foreach ($mod['lessons'] as $les) {
                if ($les['id'] === $lessonId) {
                    return (bool) $les['is_accessible'];
                }
            }
        }
        return false;
    }

    /**
     * Mark a lesson as completed if the student is authorized to access it.
     */
    public function markLessonCompleted(int $studentId, int $lessonId): bool
    {
        if (!$this->canAccessLesson($studentId, $lessonId)) {
            return false;
        }

        $stmt = db()->prepare(
            "INSERT INTO lesson_progress (student_id, lesson_id, status, started_at, completed_at)
             VALUES (?, ?, 'completed', NOW(), NOW())
             ON DUPLICATE KEY UPDATE status = 'completed', completed_at = COALESCE(completed_at, NOW())"
        );
        $stmt->execute([$studentId, $lessonId]);
        self::clearCache($studentId);
        return true;
    }

    /**
     * Build progress summaries for all active students in a given section.
     */
    public function getSectionStudentsProgress(int $sectionId): array
    {
        $stmt = db()->prepare(
            "SELECT u.id, u.username, u.full_name, u.status,
                    s.id AS section_id, s.name AS section_name, gl.name AS grade_name
             FROM student_enrollments se
             INNER JOIN users u ON u.id = se.student_id
             INNER JOIN sections s ON s.id = se.section_id
             INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE se.section_id = ? AND se.status = 'active' AND u.role = 'student'
             ORDER BY u.full_name ASC"
        );
        $stmt->execute([$sectionId]);
        $students = $stmt->fetchAll();

        $results = [];
        foreach ($students as $stu) {
            $state = $this->getStudentCurriculumState((int) $stu['id']);
            $results[] = [
                'student' => $stu,
                'progress' => $state,
            ];
        }
        return $results;
    }

    /**
     * Identify students who may need teacher attention (revision requested, >=2 failed attempts, or 0% progress).
     */
    public function getAtRiskStudents(?array $allowedSectionIds = null): array
    {
        if ($allowedSectionIds !== null && $allowedSectionIds === []) {
            return [];
        }

        $sql = "SELECT u.id, u.username, u.full_name,
                       s.id AS section_id, s.name AS section_name, gl.name AS grade_name
                FROM users u
                INNER JOIN student_enrollments se ON se.student_id = u.id AND se.status = 'active'
                INNER JOIN sections s ON s.id = se.section_id
                INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
                WHERE u.role = 'student' AND u.status = 'active'";
        $params = [];

        if ($allowedSectionIds !== null) {
            $in = implode(',', array_fill(0, count($allowedSectionIds), '?'));
            $sql .= " AND se.section_id IN ($in)";
            $params = $allowedSectionIds;
        }
        $sql .= ' ORDER BY gl.sort_order ASC, s.name ASC, u.full_name ASC';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $students = $stmt->fetchAll();
        if ($students === []) {
            return [];
        }

        // Count failed attempts on assessments not yet passed
        $failCounts = [];
        $failRows = db()->query(
            "SELECT aa.student_id, a.module_id, m.module_number, COUNT(*) AS fail_cnt
             FROM assessment_attempts aa
             INNER JOIN assessments a ON a.id = aa.assessment_id
             INNER JOIN modules m ON m.id = a.module_id
             WHERE aa.status = 'submitted' AND aa.passed = 0
               AND NOT EXISTS (
                   SELECT 1 FROM assessment_attempts aa2
                   WHERE aa2.student_id = aa.student_id AND aa2.assessment_id = aa.assessment_id AND aa2.passed = 1
               )
             GROUP BY aa.student_id, a.module_id"
        )->fetchAll();
        foreach ($failRows as $fr) {
            if ((int) $fr['fail_cnt'] >= 2) {
                $failCounts[(int) $fr['student_id']][] = 'Module ' . $fr['module_number'] . ' (' . $fr['fail_cnt'] . ' failed attempts)';
            }
        }

        $flagged = [];
        foreach ($students as $stu) {
            $sid = (int) $stu['id'];
            $state = $this->getStudentCurriculumState($sid);
            $reasons = [];

            foreach ($state['modules'] as $m) {
                if ($m['activity_status'] === 'revision_requested') {
                    $reasons[] = 'Revision pending (M' . $m['module_number'] . ')';
                }
            }
            if (!empty($failCounts[$sid])) {
                foreach ($failCounts[$sid] as $fc) {
                    $reasons[] = 'Repeated assessment struggle: ' . $fc;
                }
            }
            if ($state['overall_percent'] <= 0.0) {
                $reasons[] = 'Not yet started (0% progress)';
            }

            if ($reasons !== []) {
                $flagged[] = [
                    'student' => $stu,
                    'overall_percent' => $state['overall_percent'],
                    'reasons' => $reasons,
                ];
            }
        }

        return $flagged;
    }

    public function getStudentLessonNote(int $studentId, int $lessonId): ?array
    {
        $stmt = db()->prepare('SELECT * FROM student_lesson_notes WHERE student_id = ? AND lesson_id = ? LIMIT 1');
        $stmt->execute([$studentId, $lessonId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function saveLessonNote(int $studentId, int $lessonId, bool $isBookmarked, string $noteText): bool
    {
        if (!$this->canAccessLesson($studentId, $lessonId)) {
            return false;
        }
        $cleanNote = trim($noteText);
        $stmt = db()->prepare(
            'INSERT INTO student_lesson_notes (student_id, lesson_id, is_bookmarked, note_text)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE is_bookmarked = VALUES(is_bookmarked), note_text = VALUES(note_text)'
        );
        $stmt->execute([$studentId, $lessonId, $isBookmarked ? 1 : 0, $cleanNote !== '' ? $cleanNote : null]);
        return true;
    }

    public function getStudentNotesAndBookmarks(int $studentId): array
    {
        $stmt = db()->prepare(
            'SELECT sln.*, l.lesson_number, l.title AS lesson_title, m.id AS module_id, m.module_number, m.title AS module_title
             FROM student_lesson_notes sln
             INNER JOIN lessons l ON l.id = sln.lesson_id
             INNER JOIN modules m ON m.id = l.module_id
             WHERE sln.student_id = ? AND (sln.is_bookmarked = 1 OR (sln.note_text IS NOT NULL AND sln.note_text <> ""))
             ORDER BY sln.is_bookmarked DESC, m.module_number ASC, l.lesson_number ASC'
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }
}

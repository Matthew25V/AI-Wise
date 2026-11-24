<?php

declare(strict_types=1);

namespace App\Services;

use Throwable;

/**
 * Handles practical activity drafts, versioned submissions, resubmissions, and teacher/admin verification.
 */
class ActivityService
{
    private FileStorageService $storage;

    public function __construct(?FileStorageService $storage = null)
    {
        $this->storage = $storage ?? new FileStorageService();
    }

    public function getStudentActivityContext(int $studentId, int $moduleId): ?array
    {
        $pdo = db();
        $actStmt = $pdo->prepare('SELECT * FROM activities WHERE module_id = ? LIMIT 1');
        $actStmt->execute([$moduleId]);
        $activity = $actStmt->fetch();
        if (!$activity) {
            return null;
        }

        $activityId = (int) $activity['id'];
        $subStmt = $pdo->prepare(
            'SELECT * FROM activity_submissions WHERE activity_id = ? AND student_id = ? ORDER BY version_number DESC'
        );
        $subStmt->execute([$activityId, $studentId]);
        $versions = $subStmt->fetchAll();

        $filesBySub = [];
        $reviewsBySub = [];
        if ($versions !== []) {
            $subIds = array_map(static fn (array $v): int => (int) $v['id'], $versions);
            $inClause = implode(',', array_fill(0, count($subIds), '?'));

            $fStmt = $pdo->prepare("SELECT * FROM submission_files WHERE submission_id IN ($inClause) ORDER BY id ASC");
            $fStmt->execute($subIds);
            foreach ($fStmt->fetchAll() as $f) {
                $filesBySub[(int) $f['submission_id']][] = $f;
            }

            $rStmt = $pdo->prepare(
                "SELECT ar.*, u.full_name AS reviewer_name, u.role AS reviewer_role
                 FROM activity_reviews ar
                 INNER JOIN users u ON u.id = ar.reviewer_id
                 WHERE ar.submission_id IN ($inClause)
                 ORDER BY ar.reviewed_at DESC, ar.id DESC"
            );
            $rStmt->execute($subIds);
            foreach ($rStmt->fetchAll() as $r) {
                $reviewsBySub[(int) $r['submission_id']][] = $r;
            }
        }

        foreach ($versions as &$ver) {
            $sid = (int) $ver['id'];
            $ver['files'] = $filesBySub[$sid] ?? [];
            $ver['reviews'] = $reviewsBySub[$sid] ?? [];
            $ver['interactive_responses'] = json_decode((string) $ver['interactive_responses_json'], true) ?: [];
        }
        unset($ver);

        $latest = $versions[0] ?? null;

        return [
            'activity' => $activity,
            'interactive_items' => json_decode((string) $activity['interactive_items_json'], true) ?: [],
            'latest_submission' => $latest,
            'versions' => $versions,
        ];
    }

    /**
     * Save draft or submit/resubmit a student practical activity.
     *
     * @return array{ok: bool, error?: string, status?: string, version_number?: int}
     */
    public function saveOrSubmit(
        int $studentId,
        int $activityId,
        string $action,
        array $interactiveResponses,
        string $writtenExplanation,
        string $reflectionResponse,
        ?array $rawUploadBag,
        array $removeFileIds = []
    ): array {
        $pdo = db();
        $actStmt = $pdo->prepare('SELECT * FROM activities WHERE id = ? LIMIT 1');
        $actStmt->execute([$activityId]);
        $activity = $actStmt->fetch();
        if (!$activity) {
            return ['ok' => false, 'error' => 'Activity not found.'];
        }

        $isSubmit = $action === 'submit';
        $items = json_decode((string) $activity['interactive_items_json'], true) ?: [];

        $cleanInteractive = [];
        foreach ($items as $item) {
            $itemId = (string) $item['id'];
            $ans = trim((string) ($interactiveResponses[$itemId] ?? ''));
            if ($isSubmit && $ans === '') {
                return ['ok' => false, 'error' => 'Please complete all interactive scenario questions before submitting for review.'];
            }
            $cleanInteractive[$itemId] = $ans;
        }

        $writtenExplanation = trim($writtenExplanation);
        $reflectionResponse = trim($reflectionResponse);
        if ($isSubmit && ($writtenExplanation === '' || $reflectionResponse === '')) {
            return ['ok' => false, 'error' => 'Please complete both your written explanation and your personal reflection before submitting.'];
        }

        $latestStmt = $pdo->prepare(
            'SELECT * FROM activity_submissions WHERE activity_id = ? AND student_id = ? ORDER BY version_number DESC LIMIT 1'
        );
        $latestStmt->execute([$activityId, $studentId]);
        $latest = $latestStmt->fetch();

        if ($latest && in_array($latest['status'], ['submitted', 'under_review', 'approved'], true)) {
            return ['ok' => false, 'error' => 'Your current submission is already ' . str_replace('_', ' ', $latest['status']) . ' and cannot be modified unless a revision is requested.'];
        }

        $existingFiles = [];
        if ($latest) {
            $fStmt = $pdo->prepare('SELECT * FROM submission_files WHERE submission_id = ? ORDER BY id ASC');
            $fStmt->execute([(int) $latest['id']]);
            $existingFiles = $fStmt->fetchAll();
        }

        $removeIds = array_map('intval', $removeFileIds);
        $keptFiles = array_values(array_filter($existingFiles, static fn (array $f): bool => !in_array((int) $f['id'], $removeIds, true)));

        $normalizedNewFiles = $this->storage->normalizeUploadedFiles($rawUploadBag);
        $uploadResult = $this->storage->validateAndStoreFiles($normalizedNewFiles, count($keptFiles));
        if (!$uploadResult['ok']) {
            return ['ok' => false, 'error' => $uploadResult['error']];
        }
        $newlyStored = $uploadResult['stored_files'] ?? [];

        $newStatus = $isSubmit ? 'submitted' : 'draft';
        $pdo->beginTransaction();

        try {
            $lockStmt = $pdo->prepare(
                'SELECT * FROM activity_submissions WHERE activity_id = ? AND student_id = ? ORDER BY version_number DESC LIMIT 1 FOR UPDATE'
            );
            $lockStmt->execute([$activityId, $studentId]);
            $lockedLatest = $lockStmt->fetch();
            if ($lockedLatest && in_array($lockedLatest['status'], ['submitted', 'under_review', 'approved'], true)) {
                $pdo->rollBack();
                $rootDir = $this->storage->getSubmissionsRoot();
                foreach ($newlyStored as $sf) {
                    @unlink($rootDir . DIRECTORY_SEPARATOR . $sf['stored_name']);
                }
                return ['ok' => false, 'error' => 'Your current submission is already ' . str_replace('_', ' ', $lockedLatest['status']) . ' and cannot be modified unless a revision is requested.'];
            }

            if ($lockedLatest && $lockedLatest['status'] === 'draft') {
                // Update existing draft in place
                $submissionId = (int) $lockedLatest['id'];
                $versionNumber = (int) $lockedLatest['version_number'];

                $upd = $pdo->prepare(
                    "UPDATE activity_submissions
                     SET status = ?, interactive_responses_json = ?, written_explanation = ?,
                         reflection_response = ?, submitted_at = CASE WHEN ? = 'submitted' THEN NOW() ELSE submitted_at END
                     WHERE id = ?"
                );
                $upd->execute([
                    $newStatus,
                    json_encode($cleanInteractive, JSON_UNESCAPED_UNICODE),
                    $writtenExplanation,
                    $reflectionResponse,
                    $newStatus,
                    $submissionId,
                ]);

                if ($removeIds !== []) {
                    $rootDir = $this->storage->getSubmissionsRoot();
                    foreach ($existingFiles as $ef) {
                        if (in_array((int) $ef['id'], $removeIds, true)) {
                            $delF = $pdo->prepare('DELETE FROM submission_files WHERE id = ? AND submission_id = ?');
                            $delF->execute([(int) $ef['id'], $submissionId]);
                            @unlink($rootDir . DIRECTORY_SEPARATOR . $ef['stored_name']);
                        }
                    }
                }
            } else {
                // First submission/draft OR creating next version after revision_requested
                $versionNumber = $lockedLatest ? ((int) $lockedLatest['version_number'] + 1) : 1;
                $ins = $pdo->prepare(
                    "INSERT INTO activity_submissions
                     (activity_id, student_id, version_number, status, interactive_responses_json, written_explanation, reflection_response, submitted_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, " . ($isSubmit ? 'NOW()' : 'NULL') . ')'
                );
                $ins->execute([
                    $activityId,
                    $studentId,
                    $versionNumber,
                    $newStatus,
                    json_encode($cleanInteractive, JSON_UNESCAPED_UNICODE),
                    $writtenExplanation,
                    $reflectionResponse,
                ]);
                $submissionId = (int) $pdo->lastInsertId();

                // Carry over kept files as independent stored copies for version integrity
                if ($lockedLatest && $keptFiles !== []) {
                    $fIns = $pdo->prepare(
                        'INSERT INTO submission_files (submission_id, original_name, stored_name, mime_type, file_extension, file_size)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    foreach ($keptFiles as $kf) {
                        $cloned = $this->storage->cloneStoredFile($kf);
                        if ($cloned !== null) {
                            $fIns->execute([
                                $submissionId,
                                $cloned['original_name'],
                                $cloned['stored_name'],
                                $cloned['mime_type'],
                                $cloned['file_extension'],
                                $cloned['file_size'],
                            ]);
                        }
                    }
                }
            }

            if ($newlyStored !== []) {
                $fIns = $pdo->prepare(
                    'INSERT INTO submission_files (submission_id, original_name, stored_name, mime_type, file_extension, file_size)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                foreach ($newlyStored as $sf) {
                    $fIns->execute([
                        $submissionId,
                        $sf['original_name'],
                        $sf['stored_name'],
                        $sf['mime_type'],
                        $sf['file_extension'],
                        $sf['file_size'],
                    ]);
                }
            }

            $pdo->commit();
            ProgressService::clearCache($studentId);
            return ['ok' => true, 'status' => $newStatus, 'version_number' => $versionNumber];
        } catch (Throwable $e) {
            $pdo->rollBack();
            $rootDir = $this->storage->getSubmissionsRoot();
            foreach ($newlyStored as $sf) {
                @unlink($rootDir . DIRECTORY_SEPARATOR . $sf['stored_name']);
            }
            app_log('error', 'Activity submission failed', ['error' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'Could not save your submission. Please try again.'];
        }
    }

    /**
     * Fetch latest submissions per student+activity for a teacher's assigned sections or for admin.
     */
    public function getReviewQueue(array $actor, ?string $statusFilter = null, ?int $sectionFilter = null): array
    {
        $isAdmin = $actor['role'] === 'admin';
        $params = [];

        $sql = "SELECT sub.*, a.title AS activity_title, a.module_id, m.module_number, m.title AS module_title,
                       u.full_name AS student_name, u.username AS student_username,
                       s.id AS section_id, s.name AS section_name, gl.name AS grade_name,
                       (SELECT COUNT(*) FROM submission_files sf WHERE sf.submission_id = sub.id) AS file_count
                FROM activity_submissions sub
                INNER JOIN (
                    SELECT activity_id, student_id, MAX(version_number) AS max_ver
                    FROM activity_submissions
                    WHERE status <> 'draft'
                    GROUP BY activity_id, student_id
                ) latest ON latest.activity_id = sub.activity_id
                        AND latest.student_id = sub.student_id
                        AND latest.max_ver = sub.version_number
                INNER JOIN activities a ON a.id = sub.activity_id
                INNER JOIN modules m ON m.id = a.module_id
                INNER JOIN users u ON u.id = sub.student_id
                LEFT JOIN student_enrollments se ON se.student_id = u.id AND se.status = 'active'
                LEFT JOIN sections s ON s.id = se.section_id
                LEFT JOIN grade_levels gl ON gl.id = s.grade_level_id
                WHERE sub.status <> 'draft'";

        if (!$isAdmin) {
            $sql .= ' AND se.section_id IN (SELECT section_id FROM teacher_assignments WHERE teacher_id = ?)';
            $params[] = (int) $actor['id'];
        }

        if ($statusFilter !== null && $statusFilter !== '' && $statusFilter !== 'all') {
            $sql .= ' AND sub.status = ?';
            $params[] = $statusFilter;
        }

        if ($sectionFilter !== null && $sectionFilter > 0) {
            $sql .= ' AND s.id = ?';
            $params[] = $sectionFilter;
        }

        $sql .= " ORDER BY FIELD(sub.status, 'submitted', 'under_review', 'revision_requested', 'approved'), sub.submitted_at DESC";

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getSubmissionDetailForReviewer(int $submissionId, array $actor): ?array
    {
        $pdo = db();
        $stmt = $pdo->prepare(
            "SELECT sub.*, a.title AS activity_title, a.instructions AS activity_instructions,
                    a.interactive_items_json, a.reflection_prompt, a.rubric_notes,
                    m.module_number, m.title AS module_title,
                    u.full_name AS student_name, u.username AS student_username,
                    se.section_id, s.name AS section_name, gl.name AS grade_name
             FROM activity_submissions sub
             INNER JOIN activities a ON a.id = sub.activity_id
             INNER JOIN modules m ON m.id = a.module_id
             INNER JOIN users u ON u.id = sub.student_id
             LEFT JOIN student_enrollments se ON se.student_id = u.id AND se.status = 'active'
             LEFT JOIN sections s ON s.id = se.section_id
             LEFT JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE sub.id = ?
             LIMIT 1"
        );
        $stmt->execute([$submissionId]);
        $sub = $stmt->fetch();
        if (!$sub || $sub['status'] === 'draft') {
            return null;
        }

        if ($actor['role'] !== 'admin') {
            if ($actor['role'] !== 'teacher' || empty($sub['section_id'])) {
                abort_error(403, 'You are not authorized to review submissions outside your assigned sections.');
            }
            $chk = $pdo->prepare('SELECT 1 FROM teacher_assignments WHERE teacher_id = ? AND section_id = ? LIMIT 1');
            $chk->execute([(int) $actor['id'], (int) $sub['section_id']]);
            if (!$chk->fetchColumn()) {
                abort_error(403, 'You are not authorized to review submissions from this section.');
            }
        }

        $fStmt = $pdo->prepare('SELECT * FROM submission_files WHERE submission_id = ? ORDER BY id ASC');
        $fStmt->execute([$submissionId]);
        $files = $fStmt->fetchAll();

        // Full version and review history across all versions of this activity for this student
        $histStmt = $pdo->prepare(
            'SELECT * FROM activity_submissions WHERE activity_id = ? AND student_id = ? ORDER BY version_number DESC'
        );
        $histStmt->execute([(int) $sub['activity_id'], (int) $sub['student_id']]);
        $allVersions = $histStmt->fetchAll();

        $allIds = array_map(static fn (array $v): int => (int) $v['id'], $allVersions);
        $reviewsBySub = [];
        if ($allIds !== []) {
            $in = implode(',', array_fill(0, count($allIds), '?'));
            $rStmt = $pdo->prepare(
                "SELECT ar.*, ru.full_name AS reviewer_name, ru.role AS reviewer_role
                 FROM activity_reviews ar
                 INNER JOIN users ru ON ru.id = ar.reviewer_id
                 WHERE ar.submission_id IN ($in)
                 ORDER BY ar.reviewed_at DESC, ar.id DESC"
            );
            $rStmt->execute($allIds);
            foreach ($rStmt->fetchAll() as $r) {
                $reviewsBySub[(int) $r['submission_id']][] = $r;
            }
        }

        foreach ($allVersions as &$v) {
            $v['reviews'] = $reviewsBySub[(int) $v['id']] ?? [];
        }
        unset($v);

        return [
            'submission' => $sub,
            'interactive_items' => json_decode((string) $sub['interactive_items_json'], true) ?: [],
            'interactive_responses' => json_decode((string) $sub['interactive_responses_json'], true) ?: [],
            'files' => $files,
            'all_versions' => $allVersions,
        ];
    }

    /**
     * Record a teacher/admin verification decision on a student submission.
     *
     * @return array{ok: bool, error?: string}
     */
    public function submitReview(int $submissionId, array $reviewer, string $decision, string $feedback, array $rubric = []): array
    {
        if (!in_array($reviewer['role'], ['teacher', 'admin'], true)) {
            abort_error(403, 'Students cannot review or approve activity submissions.');
        }

        if (!in_array($decision, ['under_review', 'approved', 'revision_requested'], true)) {
            return ['ok' => false, 'error' => 'Invalid review decision selected.'];
        }

        $detail = $this->getSubmissionDetailForReviewer($submissionId, $reviewer);
        if ($detail === null) {
            return ['ok' => false, 'error' => 'Submission record not found.'];
        }

        $feedback = trim($feedback);
        if ($decision === 'revision_requested' && $feedback === '') {
            return ['ok' => false, 'error' => 'Please provide written feedback explaining what the student should revise.'];
        }
        if ($decision === 'approved' && $feedback === '') {
            $feedback = 'Activity approved. Good work demonstrating responsible AI literacy.';
        }
        if ($decision === 'under_review' && $feedback === '') {
            $feedback = 'Submission is currently under teacher review.';
        }

        $allowedLevels = ['Exemplary', 'Proficient', 'Needs Revision'];
        $rubricPayload = [];
        foreach (['accuracy', 'verification', 'reflection', 'ethics'] as $key) {
            $val = isset($rubric[$key]) ? trim((string) $rubric[$key]) : '';
            if (in_array($val, $allowedLevels, true)) {
                $rubricPayload[$key] = $val;
            } elseif (!empty($rubric[$key])) {
                $rubricPayload[$key] = 'Completed';
            }
        }
        $rubricJson = $rubricPayload !== [] ? json_encode($rubricPayload, JSON_UNESCAPED_UNICODE) : null;

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare('UPDATE activity_submissions SET status = ? WHERE id = ?');
            $upd->execute([$decision, $submissionId]);

            $ins = $pdo->prepare(
                'INSERT INTO activity_reviews (submission_id, reviewer_id, decision, rubric_json, feedback) VALUES (?, ?, ?, ?, ?)'
            );
            $ins->execute([$submissionId, (int) $reviewer['id'], $decision, $rubricJson, $feedback]);

            $pdo->commit();
            ProgressService::clearCache((int) $detail['submission']['student_id']);
            AuditService::log(
                (int) $reviewer['id'],
                'activity_reviewed',
                $detail['submission']['student_name'] . ' — M' . $detail['submission']['module_number'] . ' (' . $decision . ')',
                ['submission_id' => $submissionId, 'decision' => $decision]
            );
            return ['ok' => true];
        } catch (Throwable $e) {
            $pdo->rollBack();
            app_log('error', 'Activity review save failed', ['error' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'Failed to save review decision.'];
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use Throwable;

/**
 * Manages role-scoped campus and section announcements.
 */
class AnnouncementService
{
    public function getVisibleForStudent(int $studentId, ?int $limit = null): array
    {
        $pdo = db();
        $secStmt = $pdo->prepare("SELECT section_id FROM student_enrollments WHERE student_id = ? AND status = 'active' LIMIT 1");
        $secStmt->execute([$studentId]);
        $sectionId = $secStmt->fetchColumn();

        $sql = "SELECT DISTINCT a.*, u.full_name AS author_name, u.role AS author_role,
                       GROUP_CONCAT(CONCAT(gl.name, ' - ', s.name) ORDER BY s.name SEPARATOR ', ') AS target_sections
                FROM announcements a
                INNER JOIN users u ON u.id = a.author_id
                LEFT JOIN announcement_targets atg ON atg.announcement_id = a.id
                LEFT JOIN sections s ON s.id = atg.section_id
                LEFT JOIN grade_levels gl ON gl.id = s.grade_level_id
                WHERE a.is_published = 1
                  AND (
                    (a.scope = 'campus' AND a.target_audience IN ('all', 'students'))";

        $params = [];
        if ($sectionId !== false && $sectionId !== null) {
            $sql .= " OR (a.scope = 'section' AND atg.section_id = ?)";
            $params[] = (int) $sectionId;
        }
        $sql .= ') GROUP BY a.id ORDER BY a.published_at DESC, a.id DESC';

        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, $limit);
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getVisibleForTeacher(int $teacherId, ?int $limit = null): array
    {
        $sql = "SELECT DISTINCT a.*, u.full_name AS author_name, u.role AS author_role,
                       GROUP_CONCAT(CONCAT(gl.name, ' - ', s.name) ORDER BY s.name SEPARATOR ', ') AS target_sections
                FROM announcements a
                INNER JOIN users u ON u.id = a.author_id
                LEFT JOIN announcement_targets atg ON atg.announcement_id = a.id
                LEFT JOIN sections s ON s.id = atg.section_id
                LEFT JOIN grade_levels gl ON gl.id = s.grade_level_id
                WHERE a.is_published = 1
                  AND (
                    (a.scope = 'campus' AND a.target_audience IN ('all', 'teachers'))
                    OR a.author_id = ?
                    OR (a.scope = 'section' AND atg.section_id IN (SELECT section_id FROM teacher_assignments WHERE teacher_id = ?))
                  )
                GROUP BY a.id
                ORDER BY a.published_at DESC, a.id DESC";

        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, $limit);
        }

        $stmt = db()->prepare($sql);
        $stmt->execute([$teacherId, $teacherId]);
        return $stmt->fetchAll();
    }

    public function getAllForAdmin(): array
    {
        return db()->query(
            "SELECT a.*, u.full_name AS author_name, u.role AS author_role,
                    GROUP_CONCAT(CONCAT(gl.name, ' - ', s.name) ORDER BY s.name SEPARATOR ', ') AS target_sections
             FROM announcements a
             INNER JOIN users u ON u.id = a.author_id
             LEFT JOIN announcement_targets atg ON atg.announcement_id = a.id
             LEFT JOIN sections s ON s.id = atg.section_id
             LEFT JOIN grade_levels gl ON gl.id = s.grade_level_id
             GROUP BY a.id
             ORDER BY a.published_at DESC, a.id DESC"
        )->fetchAll();
    }

    /**
     * Create an announcement enforcing strict role and section scope rules.
     *
     * @return array{ok: bool, error?: string, announcement_id?: int}
     */
    public function createAnnouncement(array $author, array $payload): array
    {
        $role = $author['role'];
        if (!in_array($role, ['admin', 'teacher'], true)) {
            abort_error(403, 'Students cannot publish announcements.');
        }

        $title = trim((string) ($payload['title'] ?? ''));
        $message = trim((string) ($payload['message'] ?? ''));
        $scope = (string) ($payload['scope'] ?? ($role === 'teacher' ? 'section' : 'campus'));
        $audience = (string) ($payload['target_audience'] ?? ($scope === 'section' ? 'students' : 'all'));
        $sectionIds = array_values(array_unique(array_filter(array_map('intval', $payload['section_ids'] ?? []))));

        if ($title === '' || $message === '') {
            return ['ok' => false, 'error' => 'Title and announcement message are required.'];
        }

        if ($role === 'teacher') {
            $scope = 'section';
            $audience = 'students';
            if ($sectionIds === []) {
                return ['ok' => false, 'error' => 'Please select at least one assigned section for your announcement.'];
            }

            $assignedStmt = db()->prepare('SELECT section_id FROM teacher_assignments WHERE teacher_id = ?');
            $assignedStmt->execute([(int) $author['id']]);
            $allowedIds = array_map('intval', $assignedStmt->fetchAll(\PDO::FETCH_COLUMN));

            foreach ($sectionIds as $sid) {
                if (!in_array($sid, $allowedIds, true)) {
                    return ['ok' => false, 'error' => 'You are not authorized to publish announcements to an unassigned section.'];
                }
            }
        } else {
            if (!in_array($scope, ['campus', 'section'], true)) {
                $scope = 'campus';
            }
            if (!in_array($audience, ['all', 'students', 'teachers'], true)) {
                $audience = 'all';
            }
            if ($scope === 'section' && $sectionIds === []) {
                return ['ok' => false, 'error' => 'Select at least one target section when publishing a section-scoped announcement.'];
            }
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare(
                'INSERT INTO announcements (author_id, title, message, scope, target_audience, is_published)
                 VALUES (?, ?, ?, ?, ?, 1)'
            );
            $ins->execute([(int) $author['id'], mb_substr($title, 0, 200), $message, $scope, $audience]);
            $annId = (int) $pdo->lastInsertId();

            if ($scope === 'section') {
                $tIns = $pdo->prepare('INSERT INTO announcement_targets (announcement_id, section_id) VALUES (?, ?)');
                foreach ($sectionIds as $sid) {
                    $tIns->execute([$annId, $sid]);
                }
            }

            $pdo->commit();
            return ['ok' => true, 'announcement_id' => $annId];
        } catch (Throwable $e) {
            $pdo->rollBack();
            app_log('error', 'Announcement creation failed', ['error' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'Unable to publish announcement.'];
        }
    }

    public function deleteAnnouncement(int $announcementId, array $actor): bool
    {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT id, author_id FROM announcements WHERE id = ? LIMIT 1');
        $stmt->execute([$announcementId]);
        $row = $stmt->fetch();
        if (!$row) {
            return false;
        }

        if ($actor['role'] !== 'admin' && (int) $row['author_id'] !== (int) $actor['id']) {
            abort_error(403, 'You can only delete announcements you created.');
        }

        $del = $pdo->prepare('DELETE FROM announcements WHERE id = ?');
        $del->execute([$announcementId]);
        return true;
    }
}

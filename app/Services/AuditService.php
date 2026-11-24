<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Records and queries administrative, security, and review audit trail events.
 */
class AuditService
{
    public static function log(?int $actorId, string $actionType, string $targetSummary, array $details = []): void
    {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $stmt = db()->prepare(
                'INSERT INTO audit_logs (actor_id, action_type, target_summary, details_json, ip_address)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $actorId,
                mb_substr($actionType, 0, 80),
                mb_substr($targetSummary, 0, 255),
                $details !== [] ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                $ip !== null ? mb_substr((string) $ip, 0, 45) : null,
            ]);
        } catch (\Throwable $e) {
            app_log('warning', 'Audit log insert skipped', ['error' => $e->getMessage()]);
        }
    }

    public function getLogs(?string $actionFilter = null, ?string $search = null, int $limit = 100): array
    {
        $sql = "SELECT al.*, u.full_name AS actor_name, u.username AS actor_username, u.role AS actor_role
                FROM audit_logs al
                LEFT JOIN users u ON u.id = al.actor_id
                WHERE 1=1";
        $params = [];

        if ($actionFilter !== null && $actionFilter !== '' && $actionFilter !== 'all') {
            $sql .= ' AND al.action_type = ?';
            $params[] = $actionFilter;
        }
        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $sql .= ' AND (al.target_summary LIKE ? OR u.full_name LIKE ? OR u.username LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= ' ORDER BY al.created_at DESC, al.id DESC LIMIT ' . max(1, min(500, $limit));
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getActionTypes(): array
    {
        return db()->query('SELECT DISTINCT action_type FROM audit_logs ORDER BY action_type ASC')->fetchAll(\PDO::FETCH_COLUMN);
    }
}

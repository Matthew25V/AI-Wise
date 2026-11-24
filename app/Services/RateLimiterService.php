<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Database-backed sliding/fixed-window rate limiter protecting login, password changes,
 * and HTTP POST routes against brute-force and automated flood requests.
 */
class RateLimiterService
{
    public static function clientIp(): string
    {
        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
        return $ip !== '' ? $ip : '127.0.0.1';
    }

    private function makeKey(string $bucket, string $identifier): string
    {
        return $bucket . ':' . hash('sha256', strtolower(trim($identifier)));
    }

    /**
     * Check whether a request is currently allowed without incrementing the hit counter.
     *
     * @return array{allowed: bool, remaining: int, retry_after: int, hits: int}
     */
    public function check(string $bucket, string $identifier, int $maxAttempts, int $windowSeconds): array
    {
        $key = $this->makeKey($bucket, $identifier);
        $now = time();

        $stmt = db()->prepare('SELECT hits, window_start, blocked_until FROM rate_limits WHERE rate_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();

        if (!$row) {
            return ['allowed' => true, 'remaining' => $maxAttempts, 'retry_after' => 0, 'hits' => 0];
        }

        $hits = (int) $row['hits'];
        $windowStart = (int) $row['window_start'];
        $blockedUntil = (int) $row['blocked_until'];

        if ($blockedUntil > $now) {
            return [
                'allowed' => false,
                'remaining' => 0,
                'retry_after' => max(1, $blockedUntil - $now),
                'hits' => $hits,
            ];
        }

        if (($now - $windowStart) < $windowSeconds && $hits >= $maxAttempts) {
            return [
                'allowed' => false,
                'remaining' => 0,
                'retry_after' => max(1, ($windowStart + $windowSeconds) - $now),
                'hits' => $hits,
            ];
        }

        $remaining = ($now - $windowStart) >= $windowSeconds ? $maxAttempts : max(0, $maxAttempts - $hits);
        return ['allowed' => true, 'remaining' => $remaining, 'retry_after' => 0, 'hits' => $hits];
    }

    /**
     * Record a rate-limit hit and return whether the request remains allowed.
     *
     * @return array{allowed: bool, remaining: int, retry_after: int, hits: int}
     */
    public function hit(string $bucket, string $identifier, int $maxAttempts, int $windowSeconds, int $lockoutSeconds = 0): array
    {
        $pdo = db();
        $now = time();
        $key = $this->makeKey($bucket, $identifier);

        if (random_int(1, 20) === 1) {
            $cutoff = $now - 3600;
            $pdo->prepare('DELETE FROM rate_limits WHERE window_start < ? AND blocked_until < ?')->execute([$cutoff, $now]);
        }

        $stmt = $pdo->prepare('SELECT id, hits, window_start, blocked_until FROM rate_limits WHERE rate_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();

        if (!$row || (($now - (int) $row['window_start']) >= $windowSeconds && (int) $row['blocked_until'] <= $now)) {
            $ins = $pdo->prepare(
                'INSERT INTO rate_limits (rate_key, bucket_type, hits, window_start, blocked_until)
                 VALUES (?, ?, 1, ?, 0)
                 ON DUPLICATE KEY UPDATE bucket_type = VALUES(bucket_type), hits = 1, window_start = VALUES(window_start), blocked_until = 0'
            );
            $ins->execute([$key, $bucket, $now]);

            return ['allowed' => true, 'remaining' => max(0, $maxAttempts - 1), 'retry_after' => 0, 'hits' => 1];
        }

        $hits = (int) $row['hits'] + 1;
        $windowStart = (int) $row['window_start'];

        if ($hits >= $maxAttempts) {
            $blockedUntil = $lockoutSeconds > 0 ? ($now + $lockoutSeconds) : ($windowStart + $windowSeconds);
            $upd = $pdo->prepare('UPDATE rate_limits SET hits = ?, blocked_until = ? WHERE id = ?');
            $upd->execute([$hits, $blockedUntil, (int) $row['id']]);

            return [
                'allowed' => false,
                'remaining' => 0,
                'retry_after' => max(1, $blockedUntil - $now),
                'hits' => $hits,
            ];
        }

        $upd = $pdo->prepare('UPDATE rate_limits SET hits = ? WHERE id = ?');
        $upd->execute([$hits, (int) $row['id']]);

        return ['allowed' => true, 'remaining' => max(0, $maxAttempts - $hits), 'retry_after' => 0, 'hits' => $hits];
    }

    public function clear(string $bucket, string $identifier): void
    {
        $key = $this->makeKey($bucket, $identifier);
        db()->prepare('DELETE FROM rate_limits WHERE rate_key = ?')->execute([$key]);
    }
}

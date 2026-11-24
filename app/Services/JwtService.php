<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Pure native PHP RFC 7519 HMAC-SHA256 (HS256) JWT authentication service.
 * Issues, verifies, and revokes HttpOnly JWT cookies and Authorization Bearer tokens
 * bound to each user's password hash fingerprint.
 */
class JwtService
{
    public const COOKIE_NAME = 'AIWISE_JWT';
    public const ISSUER = 'AIWise-CMDI';

    private function getSecret(): string
    {
        $envSecret = trim((string) app_config('app', 'jwt_secret', ''));
        if (strlen($envSecret) >= 32) {
            return $envSecret;
        }

        $privateRoot = rtrim((string) app_config('app', 'private_storage_path'), '\\/');
        if ($privateRoot !== '') {
            if (!is_dir($privateRoot)) {
                @mkdir($privateRoot, 0750, true);
            }
            $secretFile = $privateRoot . DIRECTORY_SEPARATOR . '.jwt_secret';
            if (is_file($secretFile)) {
                $stored = trim((string) @file_get_contents($secretFile));
                if (strlen($stored) >= 32) {
                    return $stored;
                }
            }
            $generated = bin2hex(random_bytes(32));
            if (@file_put_contents($secretFile, $generated, LOCK_EX) !== false) {
                return $generated;
            }
        }

        return hash('sha256', BASE_PATH . '|AIWise_JWT_Secret_v3');
    }

    public static function passwordHashFingerprint(string $passwordHash): string
    {
        return substr(hash('sha256', $passwordHash), 0, 16);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string|false
    {
        $remainder = strlen($data) % 4;
        if ($remainder !== 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'), true);
    }

    /**
     * Issue a signed HS256 JWT token for an authenticated user.
     */
    public function issueToken(array $user, ?int $ttlSeconds = null): string
    {
        $now = time();
        $ttl = $ttlSeconds ?? ((int) app_config('app', 'session_lifetime_minutes', 60) * 60);

        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $payload = [
            'iss' => self::ISSUER,
            'sub' => (int) ($user['id'] ?? 0),
            'usr' => (string) ($user['username'] ?? ''),
            'role' => (string) ($user['role'] ?? 'student'),
            'pwh' => self::passwordHashFingerprint((string) ($user['password_hash'] ?? '')),
            'iat' => $now,
            'exp' => $now + max(60, $ttl),
            'jti' => bin2hex(random_bytes(12)),
        ];

        $h = $this->base64UrlEncode((string) json_encode($header, JSON_UNESCAPED_SLASHES));
        $p = $this->base64UrlEncode((string) json_encode($payload, JSON_UNESCAPED_SLASHES));
        $sig = hash_hmac('sha256', $h . '.' . $p, $this->getSecret(), true);
        $s = $this->base64UrlEncode($sig);

        return $h . '.' . $p . '.' . $s;
    }

    /**
     * Verify signature, header algorithm, issuer, and expiration of a JWT token.
     *
     * @return array<string, mixed>|null
     */
    public function verifyToken(string $jwt): ?array
    {
        $parts = explode('.', trim($jwt));
        if (count($parts) !== 3) {
            return null;
        }
        [$h, $p, $s] = $parts;

        $headerJson = $this->base64UrlDecode($h);
        $payloadJson = $this->base64UrlDecode($p);
        $rawSig = $this->base64UrlDecode($s);
        if ($headerJson === false || $payloadJson === false || $rawSig === false) {
            return null;
        }

        $header = json_decode($headerJson, true);
        if (!is_array($header) || ($header['alg'] ?? '') !== 'HS256' || ($header['typ'] ?? '') !== 'JWT') {
            return null;
        }

        $expectedSig = hash_hmac('sha256', $h . '.' . $p, $this->getSecret(), true);
        if (!hash_equals($expectedSig, $rawSig)) {
            return null;
        }

        $payload = json_decode($payloadJson, true);
        if (!is_array($payload)) {
            return null;
        }
        if (($payload['iss'] ?? '') !== self::ISSUER) {
            return null;
        }
        if (!isset($payload['sub'], $payload['exp']) || (int) $payload['sub'] <= 0) {
            return null;
        }
        if ((int) $payload['exp'] < time()) {
            return null;
        }

        return $payload;
    }

    public function setAuthCookie(string $jwt, ?int $ttlSeconds = null): void
    {
        $_COOKIE[self::COOKIE_NAME] = $jwt;
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        $ttl = $ttlSeconds ?? ((int) app_config('app', 'session_lifetime_minutes', 60) * 60);
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        setcookie(self::COOKIE_NAME, $jwt, [
            'expires' => time() + max(60, $ttl),
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public function clearAuthCookie(): void
    {
        unset($_COOKIE[self::COOKIE_NAME]);
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        setcookie(self::COOKIE_NAME, '', [
            'expires' => time() - 42000,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public function extractRequestToken(): ?string
    {
        $authHeader = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if ($authHeader === '' && function_exists('getallheaders')) {
            foreach ((array) getallheaders() as $name => $value) {
                if (strcasecmp((string) $name, 'Authorization') === 0) {
                    $authHeader = (string) $value;
                    break;
                }
            }
        }
        if ($authHeader !== '' && preg_match('/Bearer\s+([A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+)/i', $authHeader, $m)) {
            return $m[1];
        }

        if (!empty($_COOKIE[self::COOKIE_NAME]) && is_string($_COOKIE[self::COOKIE_NAME])) {
            return $_COOKIE[self::COOKIE_NAME];
        }

        return null;
    }
}

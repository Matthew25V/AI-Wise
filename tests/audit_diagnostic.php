<?php

declare(strict_types=1);

/**
 * AIWise Comprehensive Diagnostic & Hidden Bug Audit
 * Tests:
 * 1. Router parameters vs Controller method arguments
 * 2. View file compilation and layout consistency
 * 3. Database table & column schema integrity
 * 4. Input boundary tests across all services (Auth, Activity, Assessment, Backup, Progress, Report, Survey)
 * 5. Role & security authorization barriers
 */

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/app/bootstrap.php';

$pdo = db();
$passed = 0;
$failed = 0;
$findings = [];

function diag_assert(bool $condition, string $checkName, string $errorDetails = ''): void
{
    global $passed, $failed, $findings;
    if ($condition) {
        $passed++;
        echo "  [PASS] $checkName\n";
    } else {
        $failed++;
        $findings[] = "$checkName: $errorDetails";
        echo "  [FAIL] $checkName -> $errorDetails\n";
    }
}

echo "=== 1. ROUTE DEFINITIONS & CONTROLLER SIGNATURE AUDIT ===\n";
$router = new \App\Core\Router();
$routesClosure = require BASE_PATH . '/routes/web.php';
$routesClosure($router);

$ref = new ReflectionClass($router);
$prop = $ref->getProperty('routes');
$prop->setAccessible(true);
$allRoutes = $prop->getValue($router);

$routeCount = 0;
foreach (['GET', 'POST'] as $verb) {
    foreach ($allRoutes[$verb] ?? [] as $r) {
        $routeCount++;
        $pattern = $r['pattern'];
        [$class, $method] = $r['handler'];

        diag_assert(class_exists($class), "Controller exists: $class");
        diag_assert(method_exists($class, $method), "Method exists: $class::$method");

        $mRef = new ReflectionMethod($class, $method);
        diag_assert($mRef->isPublic(), "Method is public: $class::$method");

        preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $pattern, $paramMatches);
        $routeParamCount = count($paramMatches[1]);
        $methodRequiredParams = $mRef->getNumberOfRequiredParameters();
        diag_assert($routeParamCount >= $methodRequiredParams, "Params match for $verb $pattern ($routeParamCount >= $methodRequiredParams)");
    }
}
echo "Checked $routeCount registered routes.\n\n";

echo "=== 2. DATABASE SCHEMA INTEGRITY AUDIT ===\n";
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
$expectedTables = [
    'users', 'grade_levels', 'sections', 'student_enrollments', 'teacher_assignments',
    'modules', 'lessons', 'lesson_quizzes', 'quiz_questions', 'quiz_attempts',
    'lesson_progress', 'activities', 'activity_submissions', 'submission_files',
    'activity_reviews', 'assessments', 'assessment_questions', 'assessment_attempts',
    'assessment_answers', 'announcements', 'announcement_targets', 'backup_records',
    'platform_settings', 'learning_resources', 'student_surveys', 'student_lesson_notes',
    'audit_logs', 'rate_limits'
];
foreach ($expectedTables as $t) {
    diag_assert(in_array($t, $tables, true), "Database table '$t' exists in aiwise_db");
}

echo "\n=== 3. SERVICE BOUNDARY & EDGE CASE DIAGNOSTICS ===\n";

// 3a. AuthService edge cases
$auth = new \App\Services\AuthService();
$emptyLogin = $auth->attemptLogin('', '');
diag_assert(!$emptyLogin['ok'], "AuthService rejects empty login credentials");

$badLogin = $auth->attemptLogin('non_existent_user_99999', 'wrong_pass');
diag_assert(!$badLogin['ok'], "AuthService safely rejects non-existent user");
(new \App\Services\RateLimiterService())->clear('login_attempt', 'non_existent_user_99999|' . \App\Services\RateLimiterService::clientIp());
$pdo->exec("DELETE FROM audit_logs WHERE action_type = 'login_failed' AND target_summary LIKE '%non_existent_user_99999%'");

// 3a-2. JwtService (RFC 7519 HS256) & RateLimiterService edge cases
$jwtSvc = new \App\Services\JwtService();
$sampleJwt = $jwtSvc->issueToken(['id' => 999, 'username' => 'jwt_diag', 'role' => 'student', 'password_hash' => 'hash_v1'], 120);
$verifiedClaims = $jwtSvc->verifyToken($sampleJwt);
diag_assert(is_array($verifiedClaims) && (int) ($verifiedClaims['sub'] ?? 0) === 999, "JwtService issues and verifies HS256 JWT tokens");

$parts = explode('.', $sampleJwt);
$tamperedJwt = $parts[0] . '.' . $parts[1] . '.tampered_sig';
diag_assert($jwtSvc->verifyToken($tamperedJwt) === null, "JwtService rejects tampered JWT signatures");

$expiredJwt = $jwtSvc->issueToken(['id' => 999, 'username' => 'jwt_diag', 'role' => 'student', 'password_hash' => 'hash_v1'], -10);
// Manually build truly expired payload (issueToken enforces max(60, ttl))
$h = rtrim(strtr(base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
$p = rtrim(strtr(base64_encode(json_encode(['iss' => \App\Services\JwtService::ISSUER, 'sub' => 999, 'exp' => time() - 60])), '+/', '-_'), '=');
diag_assert($jwtSvc->verifyToken($h . '.' . $p . '.' . $parts[2]) === null, "JwtService rejects expired/re-crafted tokens");
diag_assert(\App\Services\JwtService::passwordHashFingerprint('hash_v1') !== \App\Services\JwtService::passwordHashFingerprint('hash_v2'), "JwtService binds password hash fingerprint for instant revocation on reset");

$rlSvc = new \App\Services\RateLimiterService();
$rlId = 'diag_bucket_' . bin2hex(random_bytes(3));
$r1 = $rlSvc->hit('diag_test', $rlId, 3, 60, 120);
$r2 = $rlSvc->hit('diag_test', $rlId, 3, 60, 120);
$r3 = $rlSvc->hit('diag_test', $rlId, 3, 60, 120);
$rChk = $rlSvc->check('diag_test', $rlId, 3, 60);
diag_assert($r1['allowed'] && $r2['allowed'] && !$r3['allowed'] && !$rChk['allowed'] && $rChk['retry_after'] > 0, "RateLimiterService enforces sliding threshold and locks until retry_after");
$rlSvc->clear('diag_test', $rlId);
diag_assert($rlSvc->check('diag_test', $rlId, 3, 60)['allowed'], "RateLimiterService resets cleanly after clear()");

$weakPw = validate_password_strength('weak');
diag_assert($weakPw !== null, "Password validator flags <8 chars");

$noNumPw = validate_password_strength('justletters');
diag_assert($noNumPw !== null, "Password validator flags missing numbers");

$goodPw = validate_password_strength('ValidPass123!');
diag_assert($goodPw === null, "Password validator approves strong password");

// 3b. FileStorageService edge cases
$fs = new \App\Services\FileStorageService();
$dir = $fs->getSubmissionsRoot();
diag_assert(is_dir($dir), "Private submissions storage directory exists and is accessible");

$badPath = $fs->resolveSafeFilePath('../../secret.txt');
diag_assert($badPath === null, "FileStorageService blocks path traversal");

$badFormat = $fs->validateAndStoreFiles([
    ['name' => 'malicious.php', 'type' => 'text/php', 'tmp_name' => __FILE__, 'error' => 0, 'size' => 100]
], 0);
diag_assert(!$badFormat['ok'], "FileStorageService blocks disallowed file extensions");

$tooManyFiles = $fs->validateAndStoreFiles([
    ['name' => '1.pdf', 'type' => 'application/pdf', 'tmp_name' => __FILE__, 'error' => 0, 'size' => 100],
    ['name' => '2.pdf', 'type' => 'application/pdf', 'tmp_name' => __FILE__, 'error' => 0, 'size' => 100],
    ['name' => '3.pdf', 'type' => 'application/pdf', 'tmp_name' => __FILE__, 'error' => 0, 'size' => 100],
    ['name' => '4.pdf', 'type' => 'application/pdf', 'tmp_name' => __FILE__, 'error' => 0, 'size' => 100],
], 0);
diag_assert(!$tooManyFiles['ok'], "FileStorageService enforces max 3 files limit");

// 3c. BackupService edge cases
$backup = new \App\Services\BackupService();
$backupRoot = $backup->getBackupsRoot();
diag_assert(is_dir($backupRoot), "Private backups storage directory exists and is accessible");

$badBackupPath = $backup->resolveSafeBackupPath('../../etc/passwd.sql');
diag_assert($badBackupPath === null, "BackupService blocks directory traversal on filenames");

$invalidBackup = $backup->validateBackup(999999);
diag_assert(!$invalidBackup['ok'], "BackupService safely returns false on non-existent backup ID");

// 3d. SurveyService edge cases
$survey = new \App\Services\SurveyService();
$instrument = $survey->getInstrument();
diag_assert(isset($instrument['likert_scale'], $instrument['behavioral'], $instrument['cognitive'], $instrument['emotional'], $instrument['literacy_items']), "Survey instrument has all 4 research dimensions");

$badSurveySubmit = $survey->submitSurvey(999999, 'invalid_type', []);
diag_assert(!$badSurveySubmit['ok'], "SurveyService rejects invalid survey type");

$emptySurveySubmit = $survey->submitSurvey(999999, 'pre', []);
diag_assert(!$emptySurveySubmit['ok'], "SurveyService rejects empty survey form");

// 3e. ProgressService & At-Risk edge cases
$progress = new \App\Services\ProgressService();
$atRiskAll = $progress->getAtRiskStudents(null);
diag_assert(is_array($atRiskAll), "getAtRiskStudents returns array for global scope");

$atRiskEmpty = $progress->getAtRiskStudents([]);
diag_assert($atRiskEmpty === [], "getAtRiskStudents safely handles empty allowed section filter");

$noteForLocked = $progress->saveLessonNote(999999, 999999, true, "Test note");
diag_assert(!$noteForLocked, "saveLessonNote blocks saving notes on inaccessible/locked lessons");

// 3f. AuditService edge cases
\App\Services\AuditService::log(null, 'test_diagnostic', 'Diagnostic audit verification event', ['test' => true]);
$auditLogs = (new \App\Services\AuditService())->getLogs('test_diagnostic', 'Diagnostic audit', 1);
diag_assert(!empty($auditLogs), "AuditService correctly records and queries system audit events");
$pdo->exec("DELETE FROM audit_logs WHERE action_type = 'test_diagnostic'");

echo "\n=== 4. SECURITY & VIEW CONSISTENCY AUDIT ===\n";
$viewFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(BASE_PATH . '/resources/views'));
$viewsTested = 0;
foreach ($viewFiles as $f) {
    if ($f->isFile() && $f->getExtension() === 'php') {
        $viewsTested++;
        $code = file_get_contents($f->getPathname());
        
        // Ensure no raw echo of $_GET, $_POST, $_COOKIE without e()
        $hasRawGet = preg_match('/<\?=\s*\$_GET\[/', $code);
        $hasRawPost = preg_match('/<\?=\s*\$_POST\[/', $code);
        diag_assert(!$hasRawGet && !$hasRawPost, "View {$f->getFilename()} contains no raw superglobal echos");
    }
}
echo "Audited $viewsTested view template files.\n\n";

echo "=== DIAGNOSTIC SUMMARY ===\n";
echo "Total assertions passed: $passed\n";
echo "Total assertions failed: $failed\n";
if ($failed > 0) {
    echo "\nFindings:\n";
    foreach ($findings as $f) {
        echo " - $f\n";
    }
    exit(1);
} else {
    echo "Diagnostic audit passed with 0 errors.\n";
    exit(0);
}

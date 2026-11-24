<?php

declare(strict_types=1);

/**
 * Automated End-to-End Verification Suite for AIWise against live Apache + MariaDB.
 * Run from CLI: php tests/verify_e2e.php
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Run from CLI only.\n");
    exit(1);
}

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/app/bootstrap.php';

use App\Services\BackupService;

$baseUrl = 'http://localhost/AI%20Wise/public';
$pdo = db();

$passedCount = 0;
$failedCount = 0;
$cleanupIds = [
    'users' => [],
    'sections' => [],
    'announcements' => [],
    'backups' => [],
    'temp_files' => [],
];

function check(bool $condition, string $label, string $detail = ''): void
{
    global $passedCount, $failedCount;
    if ($condition) {
        $passedCount++;
        echo "[PASS] $label\n";
    } else {
        $failedCount++;
        echo "[FAIL] $label" . ($detail !== '' ? " -> $detail" : '') . "\n";
    }
}

function http_client_create(string $name): array
{
    $cookieFile = tempnam(sys_get_temp_dir(), 'aiw_ck_' . $name . '_');
    return ['cookie' => $cookieFile];
}

function http_request(array $client, string $url, string $method = 'GET', array|string|null $postData = null, bool $followRedirects = true, bool $multipart = false): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => $client['cookie'],
        CURLOPT_COOKIEFILE => $client['cookie'],
        CURLOPT_FOLLOWLOCATION => $followRedirects,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 20,
    ]);

    if (strtoupper($method) === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($multipart) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        } else {
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($postData) ? http_build_query($postData) : (string) $postData);
        }
    }

    $raw = curl_exec($ch);
    if ($raw === false) {
        $err = curl_error($ch);
        curl_close($ch);
        return ['code' => 0, 'headers' => '', 'body' => '', 'effective_url' => $url, 'error' => $err];
    }

    $info = curl_getinfo($ch);
    $headerSize = (int) ($info['header_size'] ?? 0);
    $headers = substr($raw, 0, $headerSize);
    $body = substr($raw, $headerSize);
    curl_close($ch);

    return [
        'code' => (int) ($info['http_code'] ?? 0),
        'headers' => $headers,
        'body' => $body,
        'effective_url' => (string) ($info['url'] ?? $url),
    ];
}

function extract_csrf(string $html): string
{
    if (preg_match('/name="_csrf_token"\s+value="([^"]+)"/', $html, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }
    return '';
}

function build_post_fields(string $csrf, array $fields): array
{
    $out = ['_csrf_token' => $csrf];
    foreach ($fields as $k => $v) {
        $out[$k] = $v;
    }
    return $out;
}

echo "=== AIWise End-to-End Verification Suite ===\n\n";

$clients = [
    'anon' => http_client_create('anon'),
    'admin' => http_client_create('admin'),
    'teacher1' => http_client_create('t1'),
    'teacher2' => http_client_create('t2'),
    'student1' => http_client_create('s1'),
    'student2' => http_client_create('s2'),
];

try {
    // 1. Public Landing & Security Boundary
    $resHome = http_request($clients['anon'], $baseUrl . '/');
    check($resHome['code'] === 200, 'Public homepage returns 200 OK');
    check(str_contains($resHome['body'], 'Learn to Use') && str_contains($resHome['body'], 'Understanding Generative AI'), 'Public homepage displays hero and curriculum modules');

    $resCss = http_request($clients['anon'], $baseUrl . '/assets/css/base.css');
    $resLogo = http_request($clients['anon'], $baseUrl . '/assets/images/aiwise-logo.svg');
    $resIco = http_request($clients['anon'], $baseUrl . '/favicon.ico');
    check($resCss['code'] === 200 && $resLogo['code'] === 200 && $resIco['code'] === 200, 'Static assets (CSS, SVG logo, favicon.ico) load with 200 OK');

    $resEnvBlock = http_request($clients['anon'], 'http://localhost/AI%20Wise/.env', 'GET', null, false);
    $resAppBlock = http_request($clients['anon'], 'http://localhost/AI%20Wise/app/bootstrap.php', 'GET', null, false);
    check($resEnvBlock['code'] === 403 && $resAppBlock['code'] === 403, 'Apache blocks direct HTTP access to .env and app/ (403 Forbidden)');

    // Verify unauthenticated user cannot access protected dashboard
    $resAnonDash = http_request($clients['anon'], $baseUrl . '/student/dashboard');
    check(str_contains($resAnonDash['effective_url'], '/login'), 'Unauthenticated access to /student/dashboard redirects to /login');

    // 2. Initial Admin Setup (only if no admin exists yet; otherwise test existing setup lock and create temp admin via DB)
    $existingAdmins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    $adminUser = 'e2e_admin_' . bin2hex(random_bytes(3));
    $adminPass = 'AdM1n!' . bin2hex(random_bytes(4));

    if ($existingAdmins === 0) {
        $setupGet = http_request($clients['admin'], $baseUrl . '/setup');
        check($setupGet['code'] === 200, 'Initial /setup route accessible before first admin exists');
        $csrf = extract_csrf($setupGet['body']);
        $setupPost = http_request($clients['admin'], $baseUrl . '/setup', 'POST', [
            '_csrf_token' => $csrf,
            'full_name' => 'E2E Test Administrator',
            'username' => $adminUser,
            'email' => 'e2eadmin@example.test',
            'password' => $adminPass,
            'confirm_password' => $adminPass,
        ]);
        check($setupPost['code'] === 200 && str_contains($setupPost['effective_url'], '/login'), 'POST /setup creates initial administrator and redirects to login');

        $adminRowId = (int) $pdo->query("SELECT id FROM users WHERE username = " . $pdo->quote($adminUser))->fetchColumn();
        $cleanupIds['users'][] = $adminRowId;

        $setupLocked = http_request($clients['anon'], $baseUrl . '/setup');
        check($setupLocked['code'] === 403, 'GET /setup returns 403 Forbidden once an admin exists');
    } else {
        $insAdm = $pdo->prepare("INSERT INTO users (username, password_hash, role, full_name, status, must_change_password) VALUES (?, ?, 'admin', 'E2E Temp Admin', 'active', 0)");
        $insAdm->execute([$adminUser, password_hash($adminPass, PASSWORD_DEFAULT)]);
        $cleanupIds['users'][] = (int) $pdo->lastInsertId();
        $setupLocked = http_request($clients['anon'], $baseUrl . '/setup');
        check($setupLocked['code'] === 403, 'GET /setup returns 403 Forbidden when admin already exists');
    }

    // 3. Admin Login & Dashboard
    $loginGet = http_request($clients['admin'], $baseUrl . '/login');
    $csrf = extract_csrf($loginGet['body']);
    $adminLogin = http_request($clients['admin'], $baseUrl . '/login', 'POST', [
        '_csrf_token' => $csrf,
        'username' => $adminUser,
        'password' => $adminPass,
    ]);
    check($adminLogin['code'] === 200 && str_contains($adminLogin['effective_url'], '/admin/dashboard'), 'Admin logs in and redirects to /admin/dashboard');

    // CSRF rejection test
    $badCsrfPost = http_request($clients['admin'], $baseUrl . '/admin/settings', 'POST', ['_csrf_token' => 'invalid_token_xyz', 'platform_name' => 'Hacked']);
    check($badCsrfPost['code'] === 403, 'POST with invalid CSRF token is rejected with 403 Forbidden');

    // Fetch existing section IDs (ICT-11A, ICT-11B, ICT-12B)
    $sec11A = (int) $pdo->query("SELECT id FROM sections WHERE name = 'ICT-11A' LIMIT 1")->fetchColumn();
    $sec11B = (int) $pdo->query("SELECT id FROM sections WHERE name = 'ICT-11B' LIMIT 1")->fetchColumn();
    $sec12B = (int) $pdo->query("SELECT id FROM sections WHERE name = 'ICT-12B' LIMIT 1")->fetchColumn();

    // Admin creates Teacher 1 (assigned ICT-11A), Teacher 2 (assigned ICT-11B), Student 1 (ICT-11A), Student 2 (ICT-11B)
    $usersToCreate = [
        't1' => ['username' => 'e2e_t1_' . bin2hex(random_bytes(2)), 'full_name' => 'E2E Teacher One', 'role' => 'teacher', 'teacher_section_ids' => [$sec11A]],
        't2' => ['username' => 'e2e_t2_' . bin2hex(random_bytes(2)), 'full_name' => 'E2E Teacher Two', 'role' => 'teacher', 'teacher_section_ids' => [$sec11B]],
        's1' => ['username' => 'e2e_s1_' . bin2hex(random_bytes(2)), 'full_name' => 'E2E Student One', 'role' => 'student', 'section_id' => $sec11A],
        's2' => ['username' => 'e2e_s2_' . bin2hex(random_bytes(2)), 'full_name' => 'E2E Student Two', 'role' => 'student', 'section_id' => $sec11B],
    ];
    $tempPws = [];
    $userIds = [];

    foreach ($usersToCreate as $key => $payload) {
        $usersPage = http_request($clients['admin'], $baseUrl . '/admin/users');
        $csrf = extract_csrf($usersPage['body']);
        $postFields = ['_csrf_token' => $csrf, 'full_name' => $payload['full_name'], 'username' => $payload['username'], 'role' => $payload['role'], 'email' => ''];
        if (isset($payload['section_id'])) {
            $postFields['section_id'] = (string) $payload['section_id'];
        }
        $queryBody = http_build_query($postFields);
        if (!empty($payload['teacher_section_ids'])) {
            foreach ($payload['teacher_section_ids'] as $sid) {
                $queryBody .= '&teacher_section_ids%5B%5D=' . urlencode((string) $sid);
            }
        }
        $createRes = http_request($clients['admin'], $baseUrl . '/admin/users', 'POST', $queryBody);
        preg_match('/id="issuedTempPw">([^<]+)</', $createRes['body'], $pwMatch);
        $tempPws[$key] = html_entity_decode($pwMatch[1] ?? '', ENT_QUOTES, 'UTF-8');
        $uid = (int) $pdo->query("SELECT id FROM users WHERE username = " . $pdo->quote($payload['username']))->fetchColumn();
        $userIds[$key] = $uid;
        $cleanupIds['users'][] = $uid;
    }
    check($tempPws['s1'] !== '' && $tempPws['t1'] !== '', 'Admin user creation issues temporary passwords');

    // Admin password reset check on Student 2
    $usersPage = http_request($clients['admin'], $baseUrl . '/admin/users');
    $csrf = extract_csrf($usersPage['body']);
    $resetRes = http_request($clients['admin'], $baseUrl . '/admin/users/' . $userIds['s2'] . '/reset-password', 'POST', ['_csrf_token' => $csrf]);
    preg_match('/id="issuedTempPw">([^<]+)</', $resetRes['body'], $pwMatch2);
    $newTempS2 = html_entity_decode($pwMatch2[1] ?? '', ENT_QUOTES, 'UTF-8');
    check($newTempS2 !== '' && $newTempS2 !== $tempPws['s2'], 'Admin password reset generates new temporary password');
    $tempPws['s2'] = $newTempS2;

    // 4. First-Login Temporary Password Workflow & Role Redirects
    $loginHelper = static function (array $client, string $uname, string $tempPw, string $newPw) use ($baseUrl): array {
        $lg = http_request($client, $baseUrl . '/login');
        $c = extract_csrf($lg['body']);
        $r1 = http_request($client, $baseUrl . '/login', 'POST', ['_csrf_token' => $c, 'username' => $uname, 'password' => $tempPw]);
        $redirectedToChange = str_contains($r1['effective_url'], '/change-password');

        // Confirm bypassing change-password is blocked
        $bypassRes = http_request($client, $baseUrl . '/profile');
        $blockedBypass = str_contains($bypassRes['effective_url'], '/change-password');

        $c2 = extract_csrf($r1['body']);
        $r2 = http_request($client, $baseUrl . '/change-password', 'POST', [
            '_csrf_token' => $c2,
            'current_password' => $tempPw,
            'new_password' => $newPw,
            'confirm_password' => $newPw,
        ]);
        return ['redirected' => $redirectedToChange, 'blocked_bypass' => $blockedBypass, 'final_url' => $r2['effective_url'], 'body' => $r2['body']];
    };

    $s1Pw = 'Stu1Pass!' . random_int(100, 999);
    $t1Pw = 'Tea1Pass!' . random_int(100, 999);
    $t2Pw = 'Tea2Pass!' . random_int(100, 999);
    $s2Pw = 'Stu2Pass!' . random_int(100, 999);

    $s1Boot = $loginHelper($clients['student1'], $usersToCreate['s1']['username'], $tempPws['s1'], $s1Pw);
    $t1Boot = $loginHelper($clients['teacher1'], $usersToCreate['t1']['username'], $tempPws['t1'], $t1Pw);
    $t2Boot = $loginHelper($clients['teacher2'], $usersToCreate['t2']['username'], $tempPws['t2'], $t2Pw);
    $s2Boot = $loginHelper($clients['student2'], $usersToCreate['s2']['username'], $tempPws['s2'], $s2Pw);

    check($s1Boot['redirected'] && $s1Boot['blocked_bypass'] && str_contains($s1Boot['final_url'], '/student/dashboard'), 'Student temporary password forced change and role redirect work');
    check($t1Boot['redirected'] && str_contains($t1Boot['final_url'], '/teacher/dashboard'), 'Teacher temporary password forced change and role redirect work');

    // Cross-role unauthorized checks
    $stuTryAdmin = http_request($clients['student1'], $baseUrl . '/admin/dashboard');
    $teaTryAdmin = http_request($clients['teacher1'], $baseUrl . '/admin/users');
    check($stuTryAdmin['code'] === 403 && $teaTryAdmin['code'] === 403, 'Student and Teacher blocked from Admin routes (403 Forbidden)');

    // 5. Guided Progression & Backend Locking Verification
    $mod1Id = (int) $pdo->query('SELECT id FROM modules WHERE module_number = 1')->fetchColumn();
    $mod2Id = (int) $pdo->query('SELECT id FROM modules WHERE module_number = 2')->fetchColumn();
    $m1Lessons = $pdo->query("SELECT id, lesson_number FROM lessons WHERE module_id = $mod1Id ORDER BY lesson_number ASC")->fetchAll();

    $tryMod2 = http_request($clients['student1'], $baseUrl . '/student/modules/' . $mod2Id);
    $tryLesson2Early = http_request($clients['student1'], $baseUrl . '/student/lessons/' . $m1Lessons[1]['id']);
    check($tryMod2['code'] === 403 && $tryLesson2Early['code'] === 403, 'Locked Module 2 and Lesson 2 return 403 Forbidden on direct URL bypass attempts');

    // Complete Lesson 1 + practice quiz
    $l1Get = http_request($clients['student1'], $baseUrl . '/student/lessons/' . $m1Lessons[0]['id']);
    check($l1Get['code'] === 200 && str_contains($l1Get['body'], '1. Lesson Introduction') && str_contains($l1Get['body'], '9. Lesson Knowledge Check'), 'Lesson 1 displays structured 9-section layout');

    $csrfL1 = extract_csrf($l1Get['body']);
    $quizId1 = (int) $pdo->query("SELECT id FROM lesson_quizzes WHERE lesson_id = " . (int) $m1Lessons[0]['id'])->fetchColumn();
    $qqs = $pdo->query("SELECT id, correct_answer FROM quiz_questions WHERE quiz_id = $quizId1")->fetchAll();
    $quizPost = ['_csrf_token' => $csrfL1];
    foreach ($qqs as $qq) {
        $quizPost['answers[' . $qq['id'] . ']'] = $qq['correct_answer'];
    }
    $quizRes = http_request($clients['student1'], $baseUrl . '/student/lessons/' . $m1Lessons[0]['id'] . '/quiz', 'POST', $quizPost);
    check(str_contains($quizRes['body'], '5 out of 5 correctly (100%)'), 'Practice quiz evaluates and records 5/5 (100%) score');

    // Complete Lessons 1, 2, 3 sequentially
    foreach ($m1Lessons as $les) {
        $lg = http_request($clients['student1'], $baseUrl . '/student/lessons/' . $les['id']);
        $lc = extract_csrf($lg['body']);
        $compRes = http_request($clients['student1'], $baseUrl . '/student/lessons/' . $les['id'] . '/complete', 'POST', ['_csrf_token' => $lc]);
        check($compRes['code'] === 200, 'Completed Module 1 Lesson ' . $les['lesson_number']);
    }

    // Confirm Module 2 is STILL locked before activity approval + assessment pass
    $tryMod2AfterLessons = http_request($clients['student1'], $baseUrl . '/student/modules/' . $mod2Id);
    check($tryMod2AfterLessons['code'] === 403, 'Module 2 remains 403 locked until activity is approved and assessment passed');

    // 6. Practical Activity File Upload Restrictions & Submission -> Teacher Revision -> Resubmit -> Approval
    $actPage = http_request($clients['student1'], $baseUrl . '/student/modules/' . $mod1Id . '/activity');
    $csrfAct = extract_csrf($actPage['body']);

    // Create temp test files
    $badPhpFile = tempnam(sys_get_temp_dir(), 'bad_') . '.php';
    file_put_contents($badPhpFile, "<?php echo 'bad';");
    $bigTxtFile = tempnam(sys_get_temp_dir(), 'big_') . '.txt';
    file_put_contents($bigTxtFile, str_repeat('A', 10550000)); // > 10 MB
    $validPdf = tempnam(sys_get_temp_dir(), 'ok_') . '.pdf';
    file_put_contents($validPdf, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    $validTxt = tempnam(sys_get_temp_dir(), 'ok2_') . '.txt';
    file_put_contents($validTxt, "Student supporting notes for Module 1 AI Application Identification.");
    $cleanupIds['temp_files'] = [$badPhpFile, $bigTxtFile, $validPdf, $validTxt];

    $baseActFields = [
        '_csrf_token' => $csrfAct,
        'submit_action' => 'submit',
        'interactive[m1_s1]' => 'Suitable as a Supplementary Tool',
        'interactive[m1_s2]' => 'Not Suitable / Over-Reliance',
        'interactive[m1_s3]' => 'Suitable as a Supplementary Tool',
        'interactive[m1_s4]' => 'Not Suitable / Over-Reliance',
        'written_explanation' => 'Initial student explanation covering all 4 academic scenarios.',
        'reflection_response' => 'I will verify all AI suggestions before citing or submitting code.',
    ];

    // Test 1: Disallowed .php file
    $badExtPost = $baseActFields;
    $badExtPost['attachments[0]'] = new CURLFile($badPhpFile, 'application/x-php', 'malicious.php');
    $badExtRes = http_request($clients['student1'], $baseUrl . '/student/modules/' . $mod1Id . '/activity', 'POST', $badExtPost, true, true);
    check(str_contains($badExtRes['body'], 'Unsupported file format'), 'Server rejects disallowed .php upload');

    // Test 2: Oversized >10MB file
    $bigPost = $baseActFields;
    $bigPost['attachments[0]'] = new CURLFile($bigTxtFile, 'text/plain', 'oversized.txt');
    $bigRes = http_request($clients['student1'], $baseUrl . '/student/modules/' . $mod1Id . '/activity', 'POST', $bigPost, true, true);
    check(str_contains($bigRes['body'], 'at most 10 MB'), 'Server rejects >10 MB file upload');

    // Test 3: >3 files
    $fourPost = $baseActFields;
    for ($fi = 0; $fi < 4; $fi++) {
        $fourPost["attachments[$fi]"] = new CURLFile($validTxt, 'text/plain', "note_$fi.txt");
    }
    $fourRes = http_request($clients['student1'], $baseUrl . '/student/modules/' . $mod1Id . '/activity', 'POST', $fourPost, true, true);
    check(str_contains($fourRes['body'], 'maximum of 3 supporting files'), 'Server enforces 3-file upload limit');

    // Test 4: Valid Activity Submission with PDF attachment
    $okPost = $baseActFields;
    $okPost['attachments[0]'] = new CURLFile($validPdf, 'application/pdf', 'evidence_notes.pdf');
    $okSubRes = http_request($clients['student1'], $baseUrl . '/student/modules/' . $mod1Id . '/activity', 'POST', $okPost, true, true);
    check(str_contains($okSubRes['body'], 'Version 1') && str_contains($okSubRes['body'], 'Submitted'), 'Student submits Module 1 Practical Activity (Version 1) with valid PDF');

    // Verify private storage location and file download authorization
    $subRow = $pdo->query("SELECT id FROM activity_submissions WHERE student_id = {$userIds['s1']} ORDER BY id DESC LIMIT 1")->fetch();
    $subId1 = (int) $subRow['id'];
    $fileRow = $pdo->query("SELECT * FROM submission_files WHERE submission_id = $subId1 LIMIT 1")->fetch();
    $privPath = app_config('app', 'private_storage_path') . DIRECTORY_SEPARATOR . 'submissions' . DIRECTORY_SEPARATOR . $fileRow['stored_name'];
    check(is_file($privPath), 'Uploaded file is stored in private storage outside public/');

    $dlOwner = http_request($clients['student1'], $baseUrl . '/files/submission/' . $fileRow['id']);
    $dlOtherStu = http_request($clients['student2'], $baseUrl . '/files/submission/' . $fileRow['id']);
    $dlOtherTea = http_request($clients['teacher2'], $baseUrl . '/files/submission/' . $fileRow['id']);
    check($dlOwner['code'] === 200 && str_starts_with($dlOwner['body'], '%PDF-1.4'), 'Owning student can download private submission file');
    check($dlOtherStu['code'] === 403 && $dlOtherTea['code'] === 403, 'Unauthorized student and unassigned teacher get 403 on private file download');

    // Teacher section authorization & review workflow
    $t1UnassignedSec = http_request($clients['teacher1'], $baseUrl . '/teacher/sections/' . $sec11B);
    $t2ReviewUnauth = http_request($clients['teacher2'], $baseUrl . '/teacher/reviews/' . $subId1);
    check($t1UnassignedSec['code'] === 403 && $t2ReviewUnauth['code'] === 403, 'Teachers receive 403 Forbidden for sections and submissions outside their assignment');

    $t1RevGet = http_request($clients['teacher1'], $baseUrl . '/teacher/reviews/' . $subId1);
    $dlTeacher1 = http_request($clients['teacher1'], $baseUrl . '/files/submission/' . $fileRow['id']);
    check($t1RevGet['code'] === 200 && $dlTeacher1['code'] === 200, 'Assigned teacher can inspect submission and download private attachment');

    $csrfRev = extract_csrf($t1RevGet['body']);
    $reqRevRes = http_request($clients['teacher1'], $baseUrl . '/teacher/reviews/' . $subId1, 'POST', [
        '_csrf_token' => $csrfRev,
        'decision' => 'revision_requested',
        'feedback' => 'Please elaborate further on Scenario 4 citations.',
    ]);
    check(str_contains($reqRevRes['body'], 'Revision requested'), 'Teacher successfully requests revision with feedback');

    // Student views feedback and resubmits Version 2
    $actV2Get = http_request($clients['student1'], $baseUrl . '/student/modules/' . $mod1Id . '/activity');
    check(str_contains($actV2Get['body'], 'Please elaborate further on Scenario 4 citations.'), 'Student sees teacher revision feedback');
    $csrfV2 = extract_csrf($actV2Get['body']);
    $v2Post = $baseActFields;
    $v2Post['_csrf_token'] = $csrfV2;
    $v2Post['written_explanation'] = 'Revised detailed explanation addressing citation hallucination risks in Scenario 4.';
    $v2Res = http_request($clients['student1'], $baseUrl . '/student/modules/' . $mod1Id . '/activity', 'POST', $v2Post, true, true);
    check(str_contains($v2Res['body'], 'Version 2'), 'Student resubmits revised practical activity as Version 2');

    // Student must not be able to approve own submission
    $subId2 = (int) $pdo->query("SELECT id FROM activity_submissions WHERE student_id = {$userIds['s1']} ORDER BY version_number DESC LIMIT 1")->fetchColumn();
    $stuTryApprove = http_request($clients['student1'], $baseUrl . '/teacher/reviews/' . $subId2, 'POST', ['_csrf_token' => $csrfV2, 'decision' => 'approved', 'feedback' => 'Self']);
    check($stuTryApprove['code'] === 403, 'Student cannot access teacher review endpoint to self-approve (403 Forbidden)');

    // Teacher approves Version 2
    $t1Rev2Get = http_request($clients['teacher1'], $baseUrl . '/teacher/reviews/' . $subId2);
    $csrfRev2 = extract_csrf($t1Rev2Get['body']);
    $appRes = http_request($clients['teacher1'], $baseUrl . '/teacher/reviews/' . $subId2, 'POST', [
        '_csrf_token' => $csrfRev2,
        'decision' => 'approved',
        'feedback' => 'Great revision! Approved.',
    ]);
    check(str_contains($appRes['body'], 'Approved'), 'Teacher approves Version 2 submission');

    // 7. Final Assessment: Randomization, No Pre-Submit Answer Leak, <70% Fail, Unlimited Retake >=70% -> Unlocks Module 2
    $assOverview = http_request($clients['student1'], $baseUrl . '/student/modules/' . $mod1Id . '/assessment');
    $csrfAssStart = extract_csrf($assOverview['body']);
    $take1 = http_request($clients['student1'], $baseUrl . '/student/modules/' . $mod1Id . '/assessment/start', 'POST', ['_csrf_token' => $csrfAssStart]);
    check($take1['code'] === 200 && preg_match('#/student/assessments/attempt/(\d+)#', $take1['effective_url'], $am1), 'Student starts Final Assessment Attempt #1');
    $attempt1Id = (int) $am1[1];

    $att1Row = $pdo->query("SELECT presented_questions_json FROM assessment_attempts WHERE id = $attempt1Id")->fetch();
    $presented1 = json_decode($att1Row['presented_questions_json'], true);
    check(count($presented1) === 10, 'Final assessment selects exactly 10 randomized questions');
    check(!str_contains($take1['body'], 'Correct Answer:') && !str_contains($take1['body'], 'Explanation:'), 'Assessment attempt page does not leak answers before submission');

    // Submit Attempt 1 with intentional blanks/wrongs -> fail (<70%)
    $csrfTake1 = extract_csrf($take1['body']);
    $failPost = ['_csrf_token' => $csrfTake1];
    foreach ($presented1 as $p) {
        $failPost['answers[' . $p['question_id'] . ']'] = '__intentional_wrong__';
    }
    $failRes = http_request($clients['student1'], $baseUrl . '/student/assessments/attempt/' . $attempt1Id . '/submit', 'POST', $failPost);
    check(str_contains($failRes['body'], 'NOT YET PASSED') && str_contains($failRes['body'], 'Topics Requiring Additional Review'), 'Failing attempt (<70%) displays NOT YET PASSED, feedback, and topics to review');

    $tryMod2AfterFail = http_request($clients['student1'], $baseUrl . '/student/modules/' . $mod2Id);
    check($tryMod2AfterFail['code'] === 403, 'Module 2 remains 403 locked after failing Module 1 assessment');

    // Retake Attempt 2 and score 8/10 (80%) -> pass and unlock Module 2
    $csrfRetake = extract_csrf($failRes['body']);
    $take2 = http_request($clients['student1'], $baseUrl . '/student/modules/' . $mod1Id . '/assessment/start', 'POST', ['_csrf_token' => $csrfRetake]);
    preg_match('#/student/assessments/attempt/(\d+)#', $take2['effective_url'], $am2);
    $attempt2Id = (int) $am2[1];
    $att2Row = $pdo->query("SELECT presented_questions_json FROM assessment_attempts WHERE id = $attempt2Id")->fetch();
    $presented2 = json_decode($att2Row['presented_questions_json'], true);

    $qIds2 = array_map(static fn (array $p): int => (int) $p['question_id'], $presented2);
    $in2 = implode(',', $qIds2);
    $correctLookup = [];
    foreach ($pdo->query("SELECT id, correct_answer FROM assessment_questions WHERE id IN ($in2)")->fetchAll() as $qr) {
        $correctLookup[(int) $qr['id']] = $qr['correct_answer'];
    }

    $passPost = ['_csrf_token' => extract_csrf($take2['body'])];
    foreach ($presented2 as $idx => $p) {
        $qid = (int) $p['question_id'];
        $passPost['answers[' . $qid . ']'] = $idx < 8 ? $correctLookup[$qid] : '__wrong__';
    }
    $passRes = http_request($clients['student1'], $baseUrl . '/student/assessments/attempt/' . $attempt2Id . '/submit', 'POST', $passPost);
    check(str_contains($passRes['body'], 'PASSED') && str_contains($passRes['body'], '80.0%'), 'Retake Attempt #2 scores 80.0% and passes assessment');

    $tryMod2Unlocked = http_request($clients['student1'], $baseUrl . '/student/modules/' . $mod2Id);
    $stuDashAfter = http_request($clients['student1'], $baseUrl . '/student/dashboard');
    check($tryMod2Unlocked['code'] === 200, 'Module 2 unlocks (200 OK) after all 3 module completion requirements are satisfied');
    check(str_contains($stuDashAfter['body'], '20.0%') && str_contains($stuDashAfter['body'], '1 / 5'), 'Student dashboard reflects live DB progress (20.0%, 1 / 5 modules)');

    // 8. Announcements Scoping
    $admAnnPage = http_request($clients['admin'], $baseUrl . '/admin/announcements');
    $admAnnTitle = 'E2E Campus Notice ' . bin2hex(random_bytes(2));
    http_request($clients['admin'], $baseUrl . '/admin/announcements', 'POST', [
        '_csrf_token' => extract_csrf($admAnnPage['body']),
        'title' => $admAnnTitle,
        'scope' => 'campus',
        'target_audience' => 'all',
        'message' => 'Campus-wide announcement for E2E verification.',
    ]);
    $cleanupIds['announcements'][] = (int) $pdo->query("SELECT id FROM announcements WHERE title = " . $pdo->quote($admAnnTitle))->fetchColumn();

    $t1AnnPage = http_request($clients['teacher1'], $baseUrl . '/teacher/announcements');
    $t1AnnTitle = 'E2E ICT-11A Notice ' . bin2hex(random_bytes(2));
    $csrfT1Ann = extract_csrf($t1AnnPage['body']);
    $t1AnnBody = http_build_query([
        '_csrf_token' => $csrfT1Ann,
        'title' => $t1AnnTitle,
        'message' => 'Section 11A specific update.',
    ]) . '&section_ids%5B%5D=' . $sec11A;
    http_request($clients['teacher1'], $baseUrl . '/teacher/announcements', 'POST', $t1AnnBody);
    $cleanupIds['announcements'][] = (int) $pdo->query("SELECT id FROM announcements WHERE title = " . $pdo->quote($t1AnnTitle))->fetchColumn();

    // Teacher 1 blocked from publishing to unassigned section ICT-12B
    $t1BadAnnBody = http_build_query([
        '_csrf_token' => $csrfT1Ann,
        'title' => 'Unauthorized Ann',
        'message' => 'Should fail',
    ]) . '&section_ids%5B%5D=' . $sec12B;
    $t1BadAnnRes = http_request($clients['teacher1'], $baseUrl . '/teacher/announcements', 'POST', $t1BadAnnBody);
    check(str_contains($t1BadAnnRes['body'], 'not authorized'), 'Teacher blocked from publishing announcement to unassigned section');

    $s1AnnView = http_request($clients['student1'], $baseUrl . '/student/announcements');
    $s2AnnView = http_request($clients['student2'], $baseUrl . '/student/announcements');
    check(str_contains($s1AnnView['body'], $admAnnTitle) && str_contains($s1AnnView['body'], $t1AnnTitle), 'Student in ICT-11A sees both campus and ICT-11A announcements');
    check(str_contains($s2AnnView['body'], $admAnnTitle) && !str_contains($s2AnnView['body'], $t1AnnTitle), 'Student in ICT-11B sees campus announcement but NOT ICT-11A announcement');

    // 9. PDF Reports & Scoping
    $reportTypes = ['student_progress', 'grade_summary', 'section_progress', 'module_completion', 'assessment_results', 'activity_status'];
    $allPdfOk = true;
    foreach ($reportTypes as $rtype) {
        $pdfRes = http_request($clients['admin'], $baseUrl . '/admin/reports/generate?type=' . $rtype);
        if ($pdfRes['code'] !== 200 || !str_starts_with($pdfRes['body'], '%PDF-1.4')) {
            $allPdfOk = false;
        }
    }
    check($allPdfOk, 'All 6 Administrator PDF report types generate valid %PDF-1.4 output');

    $t1PdfOk = http_request($clients['teacher1'], $baseUrl . '/teacher/reports/generate?type=student_progress&section_id=' . $sec11A);
    $t1PdfForbidden = http_request($clients['teacher1'], $baseUrl . '/teacher/reports/generate?type=student_progress&section_id=' . $sec11B);
    $s1PdfForbidden = http_request($clients['student1'], $baseUrl . '/teacher/reports/generate?type=student_progress');
    check($t1PdfOk['code'] === 200 && str_starts_with($t1PdfOk['body'], '%PDF-1.4'), 'Teacher generates valid PDF report for assigned section');
    check($t1PdfForbidden['code'] === 403 && $s1PdfForbidden['code'] === 403, 'Teacher blocked from unassigned section PDF (403) and Student blocked from reports (403)');

    // 10. Manual SQL Backup & Safe Restore Verification
    $bkpPage = http_request($clients['admin'], $baseUrl . '/admin/backups');
    $csrfBkp = extract_csrf($bkpPage['body']);
    $bkpCreateRes = http_request($clients['admin'], $baseUrl . '/admin/backups/create', 'POST', [
        '_csrf_token' => $csrfBkp,
        'notes' => 'E2E automated verification backup',
    ]);
    $latestBkp = $pdo->query("SELECT * FROM backup_records ORDER BY id DESC LIMIT 1")->fetch();
    $cleanupIds['backups'][] = (int) $latestBkp['id'];
    $bkpFilePath = app_config('app', 'private_storage_path') . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . $latestBkp['filename'];
    check(str_contains($bkpCreateRes['body'], $latestBkp['filename']) && is_file($bkpFilePath), 'Manual SQL backup created and saved to private storage');

    $bkpDlAdmin = http_request($clients['admin'], $baseUrl . '/admin/backups/' . $latestBkp['id'] . '/download');
    $bkpDlTea = http_request($clients['teacher1'], $baseUrl . '/admin/backups/' . $latestBkp['id'] . '/download');
    check($bkpDlAdmin['code'] === 200 && str_contains($bkpDlAdmin['body'], 'CREATE TABLE'), 'Admin can download SQL backup; non-admin blocked (403: ' . ($bkpDlTea['code'] === 403 ? 'yes' : 'no') . ')');
    check($bkpDlTea['code'] === 403, 'Teacher receives 403 Forbidden on backup download');

    // Test safe restore into temporary database `aiwise_restore_test`
    $bkpService = new BackupService();
    $restoreRes = $bkpService->restoreBackup((int) $latestBkp['id'], $cleanupIds['users'][0], 'aiwise_restore_test');
    $restoredModulesCount = (int) $pdo->query('SELECT COUNT(*) FROM aiwise_restore_test.modules')->fetchColumn();
    $restoredQuestionsCount = (int) $pdo->query('SELECT COUNT(*) FROM aiwise_restore_test.assessment_questions')->fetchColumn();
    $pdo->exec('DROP DATABASE IF EXISTS aiwise_restore_test');
    check($restoreRes['ok'] && $restoredModulesCount === 5 && $restoredQuestionsCount === 100, 'Validated SQL backup restores cleanly into safe temporary database with all curriculum data');

    // 10. Admin Academic Section Creation, Student Transfer, Content Management & Scheduled Backup CLI
    $acadPage = http_request($clients['admin'], $baseUrl . '/admin/academics');
    $csrfAcad = extract_csrf($acadPage['body']);
    $testSecName = 'ICT-E2E-' . bin2hex(random_bytes(2));
    $grade11Id = (int) $pdo->query("SELECT id FROM grade_levels WHERE name = 'Grade 11' LIMIT 1")->fetchColumn();
    $secCreateRes = http_request($clients['admin'], $baseUrl . '/admin/sections', 'POST', [
        '_csrf_token' => $csrfAcad,
        'grade_level_id' => $grade11Id,
        'name' => $testSecName,
        'school_year' => '2026-2027',
        'description' => 'Temporary E2E Section',
    ]);
    $testSecId = (int) $pdo->query("SELECT id FROM sections WHERE name = " . $pdo->quote($testSecName) . " LIMIT 1")->fetchColumn();
    $cleanupIds['sections'][] = $testSecId;
    check($testSecId > 0 && str_contains($secCreateRes['body'], $testSecName), 'Admin creates new academic section');

    $transferRes = http_request($clients['admin'], $baseUrl . '/admin/enrollments', 'POST', [
        '_csrf_token' => extract_csrf($secCreateRes['body']),
        'student_id' => $userIds['s2'],
        'section_id' => $testSecId,
    ]);
    $activeSecS2 = (int) $pdo->query("SELECT section_id FROM student_enrollments WHERE student_id = {$userIds['s2']} AND status = 'active' LIMIT 1")->fetchColumn();
    check($activeSecS2 === $testSecId && str_contains($transferRes['body'], 'assigned to section'), 'Admin transfers student to another section');

    $assId1 = (int) $pdo->query("SELECT id FROM assessments WHERE module_id = $mod1Id LIMIT 1")->fetchColumn();
    $assManagePage = http_request($clients['admin'], $baseUrl . '/admin/content/assessments/' . $assId1);
    $qAddText = 'E2E verification bank question ' . bin2hex(random_bytes(3));
    $qAddRes = http_request($clients['admin'], $baseUrl . '/admin/content/assessments/' . $assId1 . '/questions', 'POST', [
        '_csrf_token' => extract_csrf($assManagePage['body']),
        'question_type' => 'true_false',
        'topic_label' => 'E2E Topic',
        'question_text' => $qAddText,
        'correct_answer' => 'True',
        'explanation' => 'Verification test explanation.',
    ]);
    $addedQid = (int) $pdo->query("SELECT id FROM assessment_questions WHERE question_text = " . $pdo->quote($qAddText) . " LIMIT 1")->fetchColumn();
    check($addedQid > 0 && str_contains($qAddRes['body'], $qAddText), 'Admin adds question to assessment bank');
    if ($addedQid > 0) {
        http_request($clients['admin'], $baseUrl . '/admin/content/questions/' . $addedQid . '/delete', 'POST', [
            '_csrf_token' => extract_csrf($qAddRes['body']),
        ]);
        $stillExists = (int) $pdo->query("SELECT COUNT(*) FROM assessment_questions WHERE id = $addedQid")->fetchColumn();
        check($stillExists === 0, 'Admin deletes unused question from assessment bank');
    }

    // Test scheduled CLI backup script
    $schedOut = [];
    $schedCode = 1;
    exec('"' . PHP_BINARY . '" "' . BASE_PATH . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'auto_backup.php"', $schedOut, $schedCode);
    $schedBkp = $pdo->query("SELECT id, filename FROM backup_records WHERE backup_type = 'scheduled' ORDER BY id DESC LIMIT 1")->fetch();
    if ($schedBkp) {
        $cleanupIds['backups'][] = (int) $schedBkp['id'];
    }
    check($schedCode === 0 && !empty($schedBkp['filename']), 'CLI auto_backup.php generates scheduled SQL backup');

} finally {
    // Clean up temporary test submissions, files, users (students first, then teachers, then admins), sections, announcements, and backups
    foreach ($cleanupIds['announcements'] as $aid) {
        if ($aid > 0) {
            $pdo->prepare('DELETE FROM announcements WHERE id = ?')->execute([$aid]);
        }
    }

    // Sweep all e2e_% temporary users cleanly (respecting FK order: delete activity_reviews -> students -> teachers -> admins)
    $e2eUsers = $pdo->query("SELECT id, role FROM users WHERE username LIKE 'e2e_%' ORDER BY FIELD(role, 'student', 'teacher', 'admin')")->fetchAll();
    foreach ($e2eUsers as $eu) {
        $uid = (int) $eu['id'];
        $sfStmt = $pdo->prepare('SELECT sf.stored_name FROM submission_files sf INNER JOIN activity_submissions sub ON sub.id = sf.submission_id WHERE sub.student_id = ?');
        $sfStmt->execute([$uid]);
        foreach ($sfStmt->fetchAll(PDO::FETCH_COLUMN) as $sn) {
            @unlink(app_config('app', 'private_storage_path') . DIRECTORY_SEPARATOR . 'submissions' . DIRECTORY_SEPARATOR . $sn);
        }
        $pdo->prepare('DELETE FROM activity_reviews WHERE reviewer_id = ?')->execute([$uid]);
        $pdo->prepare('DELETE FROM student_enrollments WHERE student_id = ?')->execute([$uid]);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
    }

    foreach ($cleanupIds['sections'] as $sid) {
        if ($sid > 0) {
            $pdo->prepare('DELETE FROM sections WHERE id = ?')->execute([$sid]);
        }
    }
    $pdo->exec("DELETE FROM sections WHERE name LIKE 'ICT-E2E-%'");

    foreach ($cleanupIds['backups'] as $bid) {
        if ($bid > 0) {
            $fn = $pdo->query("SELECT filename FROM backup_records WHERE id = $bid")->fetchColumn();
            if ($fn) {
                @unlink(app_config('app', 'private_storage_path') . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . $fn);
            }
            $pdo->prepare('DELETE FROM backup_records WHERE id = ?')->execute([$bid]);
        }
    }
    foreach ($cleanupIds['temp_files'] as $tf) {
        @unlink($tf);
    }
    foreach ($clients as $c) {
        @unlink($c['cookie']);
    }
}

echo "\n=== Verification Summary ===\n";
echo "Passed: $passedCount\n";
echo "Failed: $failedCount\n";
exit($failedCount > 0 ? 1 : 0);

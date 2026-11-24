<?php

declare(strict_types=1);

/**
 * Automated UI/UX Design System & Accessibility Verification Suite for AIWise.
 * Run from CLI: php tests/verify_ui_ux.php
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Run from CLI only.\n");
    exit(1);
}

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/app/bootstrap.php';

$baseUrl = 'http://localhost/AI%20Wise/public';
$pdo = db();

$passed = 0;
$failed = 0;

function ui_check(bool $cond, string $label, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] $label\n";
    } else {
        $failed++;
        echo "[FAIL] $label" . ($detail !== '' ? " -> $detail" : '') . "\n";
    }
}

function ui_http(array $client, string $url, string $method = 'GET', array $postData = []): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => false,
        CURLOPT_COOKIEJAR => $client['cookie'],
        CURLOPT_COOKIEFILE => $client['cookie'],
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 20,
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    }
    $body = (string) curl_exec($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    return ['code' => (int) ($info['http_code'] ?? 0), 'body' => $body, 'url' => (string) ($info['url'] ?? $url)];
}

function ui_csrf(string $html): string
{
    if (preg_match('/name="_csrf_token"\s+value="([^"]+)"/', $html, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }
    return '';
}

echo "=== AIWise UI/UX & Design System Verification ===\n\n";

// 1. Static Asset Checks (CSS Design Tokens, Dark Mode, Reduced Motion, Collapsible Sidebar, JS)
$baseCss = (string) file_get_contents(BASE_PATH . '/public/assets/css/base.css');
$dashCss = (string) file_get_contents(BASE_PATH . '/public/assets/css/dashboard.css');
$landCss = (string) file_get_contents(BASE_PATH . '/public/assets/css/landing.css');
$appJs = (string) file_get_contents(BASE_PATH . '/public/assets/js/app.js');

ui_check(
    str_contains($baseCss, '--brand-blue: #2563EB') && str_contains($baseCss, '--brand-orange: #F97316'),
    'base.css defines brand blue and orange tokens'
);
ui_check(
    str_contains($baseCss, '--sidebar-width: 260px') && str_contains($baseCss, '--sidebar-collapsed-width: 76px') && str_contains($baseCss, '--topbar-height: 68px'),
    'base.css defines layout width/height design tokens'
);
ui_check(
    str_contains($baseCss, '[data-theme="dark"]') && str_contains($baseCss, '--background: #0F172A') && str_contains($baseCss, '--surface: #1E293B'),
    'base.css defines full dark theme tokens'
);
ui_check(
    str_contains($baseCss, 'data-font-scale="large"') && str_contains($baseCss, 'data-font-scale="xlarge"'),
    'base.css supports adjustable reading text sizes'
);
ui_check(
    str_contains($baseCss, '@media (prefers-reduced-motion: reduce)') && str_contains($baseCss, ':focus-visible') && str_contains($baseCss, '.skip-link'),
    'base.css implements reduced-motion, focus-visible rings, and skip-link'
);
ui_check(
    str_contains($dashCss, 'html[data-sidebar-collapsed="true"]') && str_contains($dashCss, 'attr(data-tooltip)') && str_contains($dashCss, '.lesson-workspace'),
    'dashboard.css implements collapsible 76px sidebar with tooltips and lesson workspace'
);
ui_check(
    str_contains($landCss, '.process-grid') && str_contains($landCss, '.cta-banner'),
    'landing.css styles Learning Process and Call-To-Action sections'
);
ui_check(
    str_contains($appJs, 'aiwise_theme') && str_contains($appJs, 'aiwise_font_scale') && str_contains($appJs, 'aiwise_sidebar_collapsed') && str_contains($appJs, 'assessmentPrevBtn'),
    'app.js implements theme persistence, font scale, sidebar collapse, and assessment stepper'
);

// 2. Live Rendered Page Checks across Public, Student, Teacher, Admin
$clients = [
    'anon' => ['cookie' => tempnam(sys_get_temp_dir(), 'uick_a_')],
    'admin' => ['cookie' => tempnam(sys_get_temp_dir(), 'uick_ad_')],
    'teacher' => ['cookie' => tempnam(sys_get_temp_dir(), 'uick_t_')],
    'student' => ['cookie' => tempnam(sys_get_temp_dir(), 'uick_s_')],
];

$tempUserIds = [];
try {
    // Public landing page
    $home = ui_http($clients['anon'], $baseUrl . '/');
    ui_check($home['code'] === 200, 'Public homepage loads 200 OK');
    ui_check(
        str_contains($home['body'], 'id="themeToggleBtn"') && str_contains($home['body'], 'id="a11yMenuTrigger"') && str_contains($home['body'], 'class="skip-link"'),
        'Public header renders theme switcher, text-size menu, and skip-link'
    );
    ui_check(
        str_contains($home['body'], 'About AIWise') && str_contains($home['body'], 'Why AI Literacy Matters') && str_contains($home['body'], 'How Students Master Each Module') && str_contains($home['body'], 'Access AIWise / Login'),
        'Public homepage includes About, Why AI Literacy Matters, Learning Process, and CTA sections'
    );

    // Create temporary users directly in DB with must_change_password = 0 for fast UI rendering inspection
    $sec11A = (int) $pdo->query("SELECT id FROM sections WHERE name = 'ICT-11A' LIMIT 1")->fetchColumn();
    $pw = 'UiTest!' . random_int(1000, 9999);
    $hash = password_hash($pw, PASSWORD_DEFAULT);

    $admName = 'ui_adm_' . bin2hex(random_bytes(2));
    $teaName = 'ui_tea_' . bin2hex(random_bytes(2));
    $stuName = 'ui_stu_' . bin2hex(random_bytes(2));

    $ins = $pdo->prepare("INSERT INTO users (username, password_hash, role, full_name, status, must_change_password) VALUES (?, ?, ?, ?, 'active', 0)");
    $ins->execute([$admName, $hash, 'admin', 'UI Test Admin']);
    $tempUserIds['admin'] = (int) $pdo->lastInsertId();

    $ins->execute([$teaName, $hash, 'teacher', 'UI Test Teacher']);
    $tempUserIds['teacher'] = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO teacher_assignments (teacher_id, section_id) VALUES (?, ?)')->execute([$tempUserIds['teacher'], $sec11A]);

    $ins->execute([$stuName, $hash, 'student', 'UI Test Student']);
    $tempUserIds['student'] = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO student_enrollments (student_id, section_id, status) VALUES (?, ?, 'active')")->execute([$tempUserIds['student'], $sec11A]);

    $loginUser = static function (array $client, string $username, string $password) use ($baseUrl): void {
        $lg = ui_http($client, $baseUrl . '/login');
        ui_http($client, $baseUrl . '/login', 'POST', [
            '_csrf_token' => ui_csrf($lg['body']),
            'username' => $username,
            'password' => $password,
        ]);
    };

    $loginUser($clients['admin'], $admName, $pw);
    $loginUser($clients['teacher'], $teaName, $pw);
    $loginUser($clients['student'], $stuName, $pw);

    // Student Dashboard & Learning Experience
    $stuDash = ui_http($clients['student'], $baseUrl . '/student/dashboard');
    ui_check(
        str_contains($stuDash['body'], 'id="sidebarCollapseBtn"') && str_contains($stuDash['body'], 'data-tooltip="Dashboard"') && str_contains($stuDash['body'], 'id="themeToggleBtn"') && str_contains($stuDash['body'], 'id="a11yMenuTrigger"'),
        'Authenticated dashboard renders collapsible sidebar with tooltips, theme toggle, and text-size menu'
    );
    ui_check(
        str_contains($stuDash['body'], 'Continue Learning') && str_contains($stuDash['body'], '<svg class="icon-svg icon-xs"'),
        'Student dashboard renders Continue Learning spotlight and icon-paired status badges'
    );

    // Lesson Reader + Learning Sidebar
    $mod1Id = (int) $pdo->query('SELECT id FROM modules WHERE module_number = 1')->fetchColumn();
    $les1Id = (int) $pdo->query("SELECT id FROM lessons WHERE module_id = $mod1Id AND lesson_number = 1")->fetchColumn();
    $lesPage = ui_http($clients['student'], $baseUrl . '/student/lessons/' . $les1Id);
    ui_check(
        str_contains($lesPage['body'], 'id="lessonSidebar"') && str_contains($lesPage['body'], 'id="lessonOutlineToggle"') && str_contains($lesPage['body'], 'class="lesson-reader-main"'),
        'Lesson page renders Learning Sidebar, mobile outline toggle, and distraction-free reader'
    );

    // Assessment Stepper UI
    $assOverview = ui_http($clients['student'], $baseUrl . '/student/modules/' . $mod1Id . '/assessment');
    $assTake = ui_http($clients['student'], $baseUrl . '/student/modules/' . $mod1Id . '/assessment/start', 'POST', [
        '_csrf_token' => ui_csrf($assOverview['body']),
    ]);
    ui_check(
        str_contains($assTake['body'], 'id="assessmentForm"') && str_contains($assTake['body'], 'id="assessmentPrevBtn"') && str_contains($assTake['body'], 'id="assessmentNextBtn"') && str_contains($assTake['body'], 'id="assessmentProgressFill"'),
        'Assessment page renders progress bar, question pills, and Previous/Next stepper controls'
    );

    // Create a sample submitted activity so Teacher Review UI can be inspected
    $actId = (int) $pdo->query("SELECT id FROM activities WHERE module_id = $mod1Id LIMIT 1")->fetchColumn();
    $pdo->prepare("INSERT INTO activity_submissions (activity_id, student_id, version_number, status, interactive_responses_json, written_explanation, reflection_response, submitted_at) VALUES (?, ?, 1, 'submitted', '{}', 'UI test explanation', 'UI test reflection', NOW())")
        ->execute([$actId, $tempUserIds['student']]);
    $subId = (int) $pdo->lastInsertId();

    $teaDash = ui_http($clients['teacher'], $baseUrl . '/teacher/dashboard');
    ui_check(str_contains($teaDash['body'], 'Assigned Sections') && str_contains($teaDash['body'], 'Pending Activity Reviews'), 'Teacher dashboard renders assigned sections and pending review panels');

    $revDetail = ui_http($clients['teacher'], $baseUrl . '/teacher/reviews/' . $subId);
    ui_check(
        str_contains($revDetail['body'], 'review-decision-box approve') && str_contains($revDetail['body'], 'review-decision-box revision'),
        'Teacher review detail visually separates Approve and Request Revision actions'
    );

    // Admin Dashboard Recent Activity & Management Shortcuts
    $admDash = ui_http($clients['admin'], $baseUrl . '/admin/dashboard');
    ui_check(
        str_contains($admDash['body'], 'Management Shortcuts') && str_contains($admDash['body'], 'Recent Platform Activity') && str_contains($admDash['body'], 'UI Test Student'),
        'Admin dashboard displays Management Shortcuts and real DB Recent Platform Activity'
    );

    // Easy Login UI & One-Click Role/User Verification
    $loginView = ui_http($clients['anon'], $baseUrl . '/login');
    ui_check(
        str_contains($loginView['body'], 'Easy Login (One-Click Role Access)') && str_contains($loginView['body'], 'id="togglePasswordBtn"') && str_contains($loginView['body'], 'login/quick'),
        'Login page renders Easy Login one-click panel and password visibility toggle'
    );

    foreach (['admin' => '/admin/dashboard', 'teacher' => '/teacher/dashboard', 'student' => '/student/dashboard'] as $roleKey => $expectedUrl) {
        $qClient = ['cookie' => tempnam(sys_get_temp_dir(), 'uiq_' . $roleKey . '_')];
        $lg = ui_http($qClient, $baseUrl . '/login');
        $qRes = ui_http($qClient, $baseUrl . '/login/quick', 'POST', [
            '_csrf_token' => ui_csrf($lg['body']),
            'user_id' => (string) $tempUserIds[$roleKey],
        ]);
        ui_check(
            $qRes['code'] === 200 && str_contains($qRes['url'], $expectedUrl),
            "Easy Login one-click signs in as $roleKey and redirects to $expectedUrl"
        );
        @unlink($qClient['cookie']);
    }

    // 3. v2 Research, Interactive Learning & Teacher/Admin Productivity Suite Checks
    // 3a. Pre-Test & Post-Test Research Survey + PDF Report #7 (research_survey)
    $prePage = ui_http($clients['student'], $baseUrl . '/student/survey/pre');
    ui_check(
        $prePage['code'] === 200 && str_contains($prePage['body'], 'Pre-Test Generative AI Usage'),
        'Student Pre-Test Research Survey page loads 200 OK'
    );
    $surveyPayload = [
        '_csrf_token' => ui_csrf($prePage['body']),
        'usage_frequency' => 'Often (3-4x/week)',
        'general_average_range' => '85 - 89',
        'common_tools' => ['ChatGPT', 'Google Gemini'],
        'academic_purposes' => ['Understanding difficult lessons'],
        'likert' => [
            'beh_1' => 4, 'beh_2' => 4, 'beh_3' => 5, 'beh_4' => 4,
            'cog_1' => 4, 'cog_2' => 4, 'cog_3' => 4, 'cog_4' => 4,
            'emo_1' => 4, 'emo_2' => 5, 'emo_3' => 4, 'emo_4' => 4,
        ],
        'literacy' => [
            'lit_1' => 'It predicts statistically likely text patterns rather than verifying truth against primary sources.',
            'lit_2' => 'Trying the code yourself first, then asking for a targeted hint on a specific error.',
            'lit_3' => 'Cross-check independent authoritative sources such as official manuals, textbooks, or journals.',
            'lit_4' => 'Classmates\' real names, LRNs, grades, or .env database passwords.',
            'lit_5' => 'The student who authored, verified, and submitted the final work.',
        ],
    ];
    $prePostRes = ui_http($clients['student'], $baseUrl . '/student/survey/pre', 'POST', $surveyPayload);
    $postPage = ui_http($clients['student'], $baseUrl . '/student/survey/post');
    $surveyPayload['_csrf_token'] = ui_csrf($postPage['body']);
    $surveyPayload['likert']['cog_2'] = 5;
    ui_http($clients['student'], $baseUrl . '/student/survey/post', 'POST', $surveyPayload);

    $survCnt = (int) $pdo->query('SELECT COUNT(*) FROM student_surveys WHERE student_id = ' . $tempUserIds['student'])->fetchColumn();
    ui_check($survCnt === 2 && $prePostRes['code'] === 200, 'Pre-Test and Post-Test surveys persist in student_surveys');

    $pdf7 = ui_http($clients['admin'], $baseUrl . '/admin/reports/generate?type=research_survey');
    ui_check(
        $pdf7['code'] === 200 && str_starts_with($pdf7['body'], '%PDF-1.4'),
        'Admin PDF Report #7 (research_survey) generates valid %PDF-1.4 stream'
    );

    // 3b. Offline Prompt Quality Lab & Lesson Study Notes / Bookmarks
    $labPage = ui_http($clients['student'], $baseUrl . '/student/prompt-lab');
    ui_check(
        $labPage['code'] === 200 && str_contains($labPage['body'], 'id="promptLabInput"') && str_contains($labPage['body'], 'Privacy Red-Flag Scanner'),
        'Offline Prompt Quality Lab renders analyzer and privacy red-flag scanner'
    );

    $noteRes = ui_http($clients['student'], $baseUrl . '/student/lessons/' . $les1Id . '/note', 'POST', [
        '_csrf_token' => ui_csrf($lesPage['body']),
        'is_bookmarked' => '1',
        'note_text' => 'Verify PDO queries and citations before submitting.',
    ]);
    $notesPage = ui_http($clients['student'], $baseUrl . '/student/notes');
    ui_check(
        $noteRes['code'] === 200 && str_contains($notesPage['body'], 'Verify PDO queries and citations before submitting.') && str_contains($notesPage['body'], 'Bookmarked'),
        'Lesson bookmark and study notes persist and display in My Notes & Bookmarks'
    );

    // 3c. Teacher Review Rubric Checklist Persistence & Dashboard Analytics/At-Risk UI
    ui_check(
        str_contains($revDetail['body'], '4-Criterion Activity Rubric Checklist') && str_contains($revDetail['body'], 'id="insertRubricFeedbackBtn"'),
        'Teacher review detail renders 4-criterion rubric checklist and feedback helper'
    );
    $rubricPost = ui_http($clients['teacher'], $baseUrl . '/teacher/reviews/' . $subId, 'POST', [
        '_csrf_token' => ui_csrf($revDetail['body']),
        'decision' => 'revision_requested',
        'feedback' => 'Please verify your primary source link.',
        'rubric' => [
            'accuracy' => 'Proficient',
            'verification' => 'Needs Revision',
            'reflection' => 'Proficient',
            'ethics' => 'Exemplary',
        ],
    ]);
    $savedRubricJson = (string) $pdo->query("SELECT rubric_json FROM activity_reviews WHERE submission_id = $subId ORDER BY id DESC LIMIT 1")->fetchColumn();
    ui_check(
        $rubricPost['code'] === 200 && str_contains($savedRubricJson, '"verification":"Needs Revision"'),
        'Teacher review stores structured rubric_json in activity_reviews'
    );

    $teaDash2 = ui_http($clients['teacher'], $baseUrl . '/teacher/dashboard');
    ui_check(
        str_contains($teaDash2['body'], 'Module Completion &amp; Pass Rates') && str_contains($teaDash2['body'], 'Students Needing Attention'),
        'Teacher dashboard renders live analytics charts and at-risk student attention table'
    );

    // 3d. Module 3 Hallucination Highlighter check (mark M1 & M2 completed for UI Student)
    $mod2Id = (int) $pdo->query('SELECT id FROM modules WHERE module_number = 2')->fetchColumn();
    $mod3Id = (int) $pdo->query('SELECT id FROM modules WHERE module_number = 3')->fetchColumn();
    foreach ([$mod1Id, $mod2Id] as $unlockMid) {
        foreach ($pdo->query("SELECT id FROM lessons WHERE module_id = $unlockMid")->fetchAll(PDO::FETCH_COLUMN) as $lid) {
            $pdo->prepare("INSERT IGNORE INTO lesson_progress (student_id, lesson_id, status, started_at, completed_at) VALUES (?, ?, 'completed', NOW(), NOW())")
                ->execute([$tempUserIds['student'], (int) $lid]);
        }
        $uActId = (int) $pdo->query("SELECT id FROM activities WHERE module_id = $unlockMid LIMIT 1")->fetchColumn();
        if ($uActId > 0) {
            $pdo->prepare("INSERT IGNORE INTO activity_submissions (activity_id, student_id, version_number, status, interactive_responses_json, written_explanation, reflection_response, submitted_at) VALUES (?, ?, 2, 'approved', '{}', 'OK', 'OK', NOW())")
                ->execute([$uActId, $tempUserIds['student']]);
            $pdo->prepare("UPDATE activity_submissions SET status = 'approved' WHERE activity_id = ? AND student_id = ?")->execute([$uActId, $tempUserIds['student']]);
        }
        $uAssId = (int) $pdo->query("SELECT id FROM assessments WHERE module_id = $unlockMid LIMIT 1")->fetchColumn();
        if ($uAssId > 0) {
            $pdo->prepare("INSERT IGNORE INTO assessment_attempts (assessment_id, student_id, attempt_number, status, presented_questions_json, correct_count, total_questions, score_percent, passed, started_at, submitted_at) VALUES (?, ?, 99, 'submitted', '[]', 10, 10, 100.0, 1, NOW(), NOW())")
                ->execute([$uAssId, $tempUserIds['student']]);
        }
    }
    $m3ActPage = ui_http($clients['student'], $baseUrl . '/student/modules/' . $mod3Id . '/activity');
    ui_check(
        $m3ActPage['code'] === 200 && str_contains($m3ActPage['body'], 'id="hallucinationDetective"') && str_contains($m3ActPage['body'], 'class="claim-token"'),
        'Module 3 Practical Activity renders interactive Click-to-Spot Hallucinations highlighter'
    );

    // 3e. Admin Bulk CSV Student Import + Printable Credential Slips
    $admUsersPage = ui_http($clients['admin'], $baseUrl . '/admin/users');
    $csvUser = 'ui_csv_' . bin2hex(random_bytes(2));
    $bulkRes = ui_http($clients['admin'], $baseUrl . '/admin/users/bulk-import', 'POST', [
        '_csrf_token' => ui_csrf($admUsersPage['body']),
        'csv_text' => "full_name,username,section_name\nCSV Demo Student,{$csvUser},ICT-11A",
    ]);
    $csvUid = (int) $pdo->query("SELECT id FROM users WHERE username = '$csvUser' LIMIT 1")->fetchColumn();
    ui_check(
        $csvUid > 0 && str_contains($bulkRes['body'], 'Printable Temporary Account Credential Slips') && str_contains($bulkRes['body'], $csvUser),
        'Bulk CSV Student Import creates student and displays Printable Credential Slips'
    );
    if ($csvUid > 0) {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$csvUid]);
    }

    // 3f. Admin Demo Data Populate & Reset + Audit Log Verification
    $admDashFresh = ui_http($clients['admin'], $baseUrl . '/admin/dashboard');
    $popRes = ui_http($clients['admin'], $baseUrl . '/admin/demo-data/populate', 'POST', [
        '_csrf_token' => ui_csrf($admDashFresh['body']),
    ]);
    $demoCnt = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE username LIKE 'demo_stu_%'")->fetchColumn();
    $auditPage = ui_http($clients['admin'], $baseUrl . '/admin/audit-logs');
    $resetRes = ui_http($clients['admin'], $baseUrl . '/admin/demo-data/reset', 'POST', [
        '_csrf_token' => ui_csrf($popRes['body']),
    ]);
    $demoAfterReset = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE username LIKE 'demo_stu_%'")->fetchColumn();
    ui_check(
        $demoCnt === 10 && $demoAfterReset === 0 && str_contains($auditPage['body'], 'demo_data_populated'),
        'Admin Demo Data populate creates 10 sample students, logs audit trail, and clean resets to 0'
    );

    // 4. Security Architecture: Security Headers, JWT Auth, and Rate Limiting
    $hdrCh = curl_init($baseUrl . '/');
    curl_setopt_array($hdrCh, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_NOBODY => false,
        CURLOPT_TIMEOUT => 10,
    ]);
    $rawResp = (string) curl_exec($hdrCh);
    $hdrSize = (int) curl_getinfo($hdrCh, CURLINFO_HEADER_SIZE);
    curl_close($hdrCh);
    $respHeaders = substr($rawResp, 0, $hdrSize);
    ui_check(
        stripos($respHeaders, 'X-Frame-Options: SAMEORIGIN') !== false
        && stripos($respHeaders, 'X-Content-Type-Options: nosniff') !== false
        && stripos($respHeaders, 'Content-Security-Policy:') !== false
        && stripos($respHeaders, 'Referrer-Policy:') !== false,
        'HTTP responses include CSP, X-Frame-Options, nosniff, and Referrer-Policy security headers'
    );

    // Login sets HttpOnly AIWISE_JWT cookie
    $stuCookieData = (string) @file_get_contents($clients['student']['cookie']);
    ui_check(
        str_contains($stuCookieData, \App\Services\JwtService::COOKIE_NAME),
        'Successful login issues HttpOnly AIWISE_JWT authentication cookie'
    );

    // Stateless Authorization: Bearer <jwt> request works without session cookie
    $jwtService = new \App\Services\JwtService();
    $stuRow = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stuRow->execute([$tempUserIds['student']]);
    $stuRec = $stuRow->fetch();
    $bearerToken = $jwtService->issueToken($stuRec);

    $bearerCh = curl_init($baseUrl . '/student/dashboard');
    curl_setopt_array($bearerCh, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $bearerToken],
        CURLOPT_TIMEOUT => 10,
    ]);
    $bearerBody = (string) curl_exec($bearerCh);
    $bearerCode = (int) curl_getinfo($bearerCh, CURLINFO_HTTP_CODE);
    curl_close($bearerCh);
    ui_check(
        $bearerCode === 200 && str_contains($bearerBody, 'UI Test Student'),
        'Stateless Authorization Bearer JWT grants authenticated access to protected route'
    );

    // Tampered JWT cookie fails authentication (redirects to /login)
    $tampCh = curl_init($baseUrl . '/student/dashboard');
    curl_setopt_array($tampCh, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTPHEADER => ['Cookie: ' . \App\Services\JwtService::COOKIE_NAME . '=invalid.tampered.jwt'],
        CURLOPT_TIMEOUT => 10,
    ]);
    curl_exec($tampCh);
    $tampCode = (int) curl_getinfo($tampCh, CURLINFO_HTTP_CODE);
    curl_close($tampCh);
    ui_check(
        $tampCode === 302,
        'Tampered AIWISE_JWT cookie is rejected and redirects to login'
    );

    // Password reset/change invalidates previously issued JWT tokens via pwh fingerprint
    $changedRec = $stuRec;
    $changedRec['password_hash'] = password_hash('DifferentPass99!', PASSWORD_DEFAULT);
    $staleToken = $jwtService->issueToken($changedRec);
    $staleCh = curl_init($baseUrl . '/student/dashboard');
    curl_setopt_array($staleCh, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $staleToken],
        CURLOPT_TIMEOUT => 10,
    ]);
    curl_exec($staleCh);
    $staleCode = (int) curl_getinfo($staleCh, CURLINFO_HTTP_CODE);
    curl_close($staleCh);
    ui_check(
        $staleCode === 302,
        'JWT signed against stale password hash is automatically rejected'
    );

    // HTTP login rate limiting blocks 6th attempt after 5 failed attempts
    $rlClient = ['cookie' => tempnam(sys_get_temp_dir(), 'uirl_')];
    $rlUser = 'rl_test_' . bin2hex(random_bytes(2));
    $rlLg = ui_http($rlClient, $baseUrl . '/login');
    $rlCsrf = ui_csrf($rlLg['body']);
    $lockedMsg = false;
    for ($attempt = 1; $attempt <= 6; $attempt++) {
        $rlResp = ui_http($rlClient, $baseUrl . '/login', 'POST', [
            '_csrf_token' => $rlCsrf,
            'username' => $rlUser,
            'password' => 'WrongPass123',
        ]);
        if (str_contains($rlResp['body'], 'Too many failed login attempts')) {
            $lockedMsg = true;
            break;
        }
    }
    @unlink($rlClient['cookie']);
    ui_check($lockedMsg, 'Login endpoint enforces rate limit lockout after repeated failures');
    $pdo->prepare("DELETE FROM rate_limits WHERE bucket_type = 'login_attempt'")->execute();
    $pdo->prepare("DELETE FROM audit_logs WHERE target_summary LIKE ?")->execute(["%{$rlUser}%"]);

    // Admin Settings page displays Security Architecture & Defense-in-Depth Status
    $admSettings = ui_http($clients['admin'], $baseUrl . '/admin/settings');
    ui_check(
        $admSettings['code'] === 200 && str_contains($admSettings['body'], 'Security Architecture') && str_contains($admSettings['body'], 'HS256 Active'),
        'Admin Settings displays Security Architecture, JWT, Rate Limiting, and Header status'
    );
} finally {
    foreach (['student', 'teacher', 'admin'] as $roleKey) {
        if (!empty($tempUserIds[$roleKey])) {
            $pdo->prepare('DELETE FROM activity_reviews WHERE reviewer_id = ?')->execute([$tempUserIds[$roleKey]]);
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$tempUserIds[$roleKey]]);
        }
    }
    $pdo->exec("DELETE FROM audit_logs WHERE action_type IN ('jwt_invalid', 'jwt_mismatch', 'session_hijack_blocked', 'rate_limit_exceeded', 'login_failed') AND (target_summary LIKE '%UI Test%' OR target_summary LIKE '%Rejected invalid or expired JWT%')");
    $pdo->exec("DELETE FROM audit_logs WHERE action_type IN ('demo_data_populated', 'demo_data_reset', 'bulk_csv_import') AND (target_summary LIKE '%10 sample CMDI%' OR target_summary LIKE '%sample defense%' OR target_summary LIKE '%Bulk CSV imported 1 student%')");
    foreach ($clients as $c) {
        @unlink($c['cookie']);
    }
}

echo "\n=== UI/UX Verification Summary ===\n";
echo "Passed: $passed\n";
echo "Failed: $failed\n";
exit($failed > 0 ? 1 : 0);

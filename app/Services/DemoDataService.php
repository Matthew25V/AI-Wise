<?php

declare(strict_types=1);

namespace App\Services;

use Throwable;

/**
 * Generates and resets realistic Grade 11/12 TVL-ICT sample defense data
 * cleanly tagged with demo_stu_% usernames so real user accounts are never touched.
 */
class DemoDataService
{
    public function populateDefenseData(int $adminId): array
    {
        $pdo = db();
        $sections = $pdo->query(
            "SELECT s.id, s.name FROM sections s INNER JOIN grade_levels gl ON gl.id = s.grade_level_id WHERE s.is_active = 1 ORDER BY gl.sort_order ASC, s.name ASC"
        )->fetchAll();

        if ($sections === []) {
            return ['ok' => false, 'error' => 'No active sections found to populate sample students.'];
        }

        $sectionIds = array_map(static fn (array $s): int => (int) $s['id'], $sections);
        $modules = $pdo->query('SELECT id, module_number FROM modules ORDER BY module_number ASC')->fetchAll();
        $lessonsByMod = [];
        foreach ($pdo->query('SELECT id, module_id, lesson_number FROM lessons ORDER BY module_id, lesson_number')->fetchAll() as $l) {
            $lessonsByMod[(int) $l['module_id']][] = (int) $l['id'];
        }
        $actByMod = [];
        foreach ($pdo->query('SELECT id, module_id FROM activities')->fetchAll() as $a) {
            $actByMod[(int) $a['module_id']] = (int) $a['id'];
        }
        $assByMod = [];
        foreach ($pdo->query('SELECT id, module_id FROM assessments')->fetchAll() as $as) {
            $assByMod[(int) $as['module_id']] = (int) $as['id'];
        }

        // Pick a reviewer (first active teacher or admin)
        $reviewerId = (int) $pdo->query("SELECT id FROM users WHERE role IN ('teacher', 'admin') AND status = 'active' ORDER BY FIELD(role, 'teacher', 'admin'), id ASC LIMIT 1")->fetchColumn();
        if ($reviewerId <= 0) {
            $reviewerId = $adminId;
        }

        $demoProfiles = [
            ['demo_stu_01', 'Angela Reyes', 0, 5, 'approved', 'Daily', '90 and above', 4.6, 4.7, 4.5, 90.0],
            ['demo_stu_02', 'Bryan Villanueva', 0, 4, 'approved', 'Often (3-4x/week)', '85 - 89', 4.3, 4.4, 4.2, 80.0],
            ['demo_stu_03', 'Clarisse Mendoza', 0, 3, 'submitted', 'Often (3-4x/week)', '85 - 89', 4.1, 4.2, 4.0, 80.0],
            ['demo_stu_04', 'Daniel Bautista', 1, 2, 'revision_requested', 'Sometimes (1-2x/week)', '80 - 84', 3.6, 3.5, 3.4, 70.0],
            ['demo_stu_05', 'Erica Navarro', 1, 2, 'approved', 'Daily', '85 - 89', 4.2, 4.3, 4.4, 80.0],
            ['demo_stu_06', 'Francis Aquino', 1, 1, 'submitted', 'Sometimes (1-2x/week)', '80 - 84', 3.8, 3.9, 3.7, 70.0],
            ['demo_stu_07', 'Gabriel Soriano', 2, 1, 'failed_twice', 'Rarely (1-2x/month)', '75 - 79', 2.9, 3.0, 2.8, 60.0],
            ['demo_stu_08', 'Hannah De Leon', 2, 0, 'not_started', 'Never', '75 - 79', 2.7, 2.8, 3.1, 60.0],
            ['demo_stu_09', 'Ivan Castaneda', 3, 5, 'approved', 'Often (3-4x/week)', '90 and above', 4.5, 4.6, 4.7, 100.0],
            ['demo_stu_10', 'Jasmine Pascual', 3, 3, 'under_review', 'Sometimes (1-2x/week)', '85 - 89', 4.0, 4.1, 4.2, 80.0],
        ];

        $pdo->beginTransaction();
        try {
            // Ensure existing active teachers without assigned sections get assigned to the first 2 active sections for rich Teacher Dashboard demos
            $teachers = $pdo->query("SELECT id FROM users WHERE role = 'teacher' AND status = 'active'")->fetchAll(\PDO::FETCH_COLUMN);
            $chkTeacherAssign = $pdo->prepare('SELECT COUNT(*) FROM teacher_assignments WHERE teacher_id = ?');
            $tIns = $pdo->prepare('INSERT IGNORE INTO teacher_assignments (teacher_id, section_id) VALUES (?, ?)');
            foreach ($teachers as $tid) {
                $chkTeacherAssign->execute([(int) $tid]);
                if ((int) $chkTeacherAssign->fetchColumn() === 0) {
                    foreach (array_slice($sectionIds, 0, 2) as $sid) {
                        $tIns->execute([(int) $tid, $sid]);
                    }
                }
            }

            $createdCount = 0;
            $demoPwHash = password_hash('DemoPass123!', PASSWORD_DEFAULT);
            $activeEnrStmt = $pdo->prepare("SELECT section_id FROM student_enrollments WHERE student_id = ? AND status = 'active' LIMIT 1");
            $subLookupStmt = $pdo->prepare('SELECT id FROM activity_submissions WHERE activity_id = ? AND student_id = ? ORDER BY id DESC LIMIT 1');
            $revCountStmt = $pdo->prepare('SELECT COUNT(*) FROM activity_reviews WHERE submission_id = ?');

            foreach ($demoProfiles as $idx => $p) {
                [$uname, $fname, $secOffset, $completedMods, $stageFlag, $freq, $avgRange, $beh, $cog, $emo, $litPost] = $p;
                $targetSecId = $sectionIds[$secOffset % count($sectionIds)];

                $existStmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
                $existStmt->execute([$uname]);
                $uid = (int) $existStmt->fetchColumn();

                if ($uid === 0) {
                    $uIns = $pdo->prepare(
                        "INSERT INTO users (username, password_hash, role, full_name, status, must_change_password, created_by)
                         VALUES (?, ?, 'student', ?, 'active', 0, ?)"
                    );
                    $uIns->execute([$uname, $demoPwHash, $fname, $adminId]);
                    $uid = (int) $pdo->lastInsertId();
                    $createdCount++;
                }

                $activeEnrStmt->execute([$uid]);
                $currentSecId = $activeEnrStmt->fetchColumn();
                if ($currentSecId === false || (int) $currentSecId !== $targetSecId) {
                    $pdo->prepare("UPDATE student_enrollments SET status = 'transferred' WHERE student_id = ? AND status = 'active'")->execute([$uid]);
                    $pdo->prepare("INSERT INTO student_enrollments (student_id, section_id, status) VALUES (?, ?, 'active')")->execute([$uid, $targetSecId]);
                }

                // Pre-Survey for all 10 demo students
                $preTools = json_encode(['ChatGPT', 'Google Gemini'], JSON_UNESCAPED_UNICODE);
                $prePurp = json_encode(['Understanding difficult lessons', 'Research & topic outlining'], JSON_UNESCAPED_UNICODE);
                $pdo->prepare(
                    "INSERT INTO student_surveys (student_id, survey_type, usage_frequency, common_tools_json, academic_purposes_json, general_average_range, behavioral_score, cognitive_score, emotional_score, literacy_score, responses_json)
                     VALUES (?, 'pre', ?, ?, ?, ?, ?, ?, ?, ?, '{}')
                     ON DUPLICATE KEY UPDATE behavioral_score = VALUES(behavioral_score)"
                )->execute([$uid, $freq, $preTools, $prePurp, $avgRange, max(2.2, round($beh - 0.9, 2)), max(2.3, round($cog - 1.0, 2)), max(2.4, round($emo - 0.8, 2)), max(40.0, $litPost - 25.0)]);

                // Post-Survey for students who completed >= 3 modules
                if ($completedMods >= 3) {
                    $pdo->prepare(
                        "INSERT INTO student_surveys (student_id, survey_type, usage_frequency, common_tools_json, academic_purposes_json, general_average_range, behavioral_score, cognitive_score, emotional_score, literacy_score, responses_json)
                         VALUES (?, 'post', ?, ?, ?, ?, ?, ?, ?, ?, '{}')
                         ON DUPLICATE KEY UPDATE behavioral_score = VALUES(behavioral_score)"
                    )->execute([$uid, $freq, $preTools, $prePurp, $avgRange, $beh, $cog, $emo, $litPost]);
                }

                // Populate completed modules
                foreach ($modules as $mIdx => $mod) {
                    $mid = (int) $mod['id'];
                    $mNum = (int) $mod['module_number'];
                    $lessons = $lessonsByMod[$mid] ?? [];
                    $actId = $actByMod[$mid] ?? null;
                    $assId = $assByMod[$mid] ?? null;

                    if ($mIdx < $completedMods) {
                        foreach ($lessons as $lid) {
                            $pdo->prepare("INSERT IGNORE INTO lesson_progress (student_id, lesson_id, status, started_at, completed_at) VALUES (?, ?, 'completed', NOW(), NOW())")
                                ->execute([$uid, $lid]);
                        }
                        if ($actId) {
                            $pdo->prepare(
                                "INSERT IGNORE INTO activity_submissions (activity_id, student_id, version_number, status, interactive_responses_json, written_explanation, reflection_response, submitted_at)
                                 VALUES (?, ?, 1, 'approved', '{}', 'Verified sample explanation covering module concepts.', 'Reflected on responsible and independent AI use.', NOW())"
                            )->execute([$actId, $uid]);
                            $subLookupStmt->execute([$actId, $uid]);
                            $subId = (int) $subLookupStmt->fetchColumn();
                            $hasRev = 0;
                            if ($subId > 0) {
                                $revCountStmt->execute([$subId]);
                                $hasRev = (int) $revCountStmt->fetchColumn();
                            }
                            if ($subId > 0 && $hasRev === 0) {
                                $pdo->prepare("INSERT INTO activity_reviews (submission_id, reviewer_id, decision, rubric_json, feedback) VALUES (?, ?, 'approved', ?, 'Well-verified response and clear personal reflection.')")
                                    ->execute([$subId, $reviewerId, json_encode(['accuracy' => true, 'verification' => true, 'reflection' => true, 'ethics' => true])]);
                            }
                        }
                        if ($assId) {
                            $score = 70.0 + (($idx + $mNum) % 4) * 10.0;
                            $correct = (int) round($score / 10);
                            $pdo->prepare(
                                "INSERT IGNORE INTO assessment_attempts (assessment_id, student_id, attempt_number, status, presented_questions_json, correct_count, total_questions, score_percent, passed, started_at, submitted_at)
                                 VALUES (?, ?, 1, 'submitted', '[]', ?, 10, ?, 1, NOW(), NOW())"
                            )->execute([$assId, $uid, $correct, $score]);
                        }
                    } elseif ($mIdx === $completedMods && $stageFlag !== 'not_started') {
                        // In-progress module activity / at-risk states
                        if (!empty($lessons[0])) {
                            $pdo->prepare("INSERT IGNORE INTO lesson_progress (student_id, lesson_id, status, started_at, completed_at) VALUES (?, ?, 'completed', NOW(), NOW())")
                                ->execute([$uid, $lessons[0]]);
                        }
                        if ($actId && in_array($stageFlag, ['submitted', 'under_review', 'revision_requested'], true)) {
                            $pdo->prepare(
                                "INSERT IGNORE INTO activity_submissions (activity_id, student_id, version_number, status, interactive_responses_json, written_explanation, reflection_response, submitted_at)
                                 VALUES (?, ?, 1, ?, '{}', 'Student sample draft explanation for defense demonstration.', 'Initial reflection on evaluating AI responses.', NOW())"
                            )->execute([$actId, $uid, $stageFlag]);
                            if ($stageFlag === 'revision_requested') {
                                $subLookupStmt->execute([$actId, $uid]);
                                $subId = (int) $subLookupStmt->fetchColumn();
                                $hasRev = 0;
                                if ($subId > 0) {
                                    $revCountStmt->execute([$subId]);
                                    $hasRev = (int) $revCountStmt->fetchColumn();
                                }
                                if ($subId > 0 && $hasRev === 0) {
                                    $pdo->prepare("INSERT INTO activity_reviews (submission_id, reviewer_id, decision, feedback) VALUES (?, ?, 'revision_requested', 'Please specify which authoritative documentation you checked to verify the claims.')")
                                        ->execute([$subId, $reviewerId]);
                                }
                            }
                        }
                        if ($assId && $stageFlag === 'failed_twice') {
                            for ($att = 1; $att <= 2; $att++) {
                                $pdo->prepare(
                                    "INSERT IGNORE INTO assessment_attempts (assessment_id, student_id, attempt_number, status, presented_questions_json, correct_count, total_questions, score_percent, passed, started_at, submitted_at)
                                     VALUES (?, ?, ?, 'submitted', '[]', 5, 10, 50.00, 0, NOW(), NOW())"
                                )->execute([$assId, $uid, $att]);
                            }
                        }
                    }
                }
            }

            $pdo->commit();
            ProgressService::clearCache();
            AuditService::log($adminId, 'demo_data_populated', 'Populated sample CMDI Bay 2 defense dataset (10 demo students)');
            return ['ok' => true, 'created' => $createdCount, 'total_demo' => count($demoProfiles)];
        } catch (Throwable $e) {
            $pdo->rollBack();
            app_log('error', 'Demo data generation failed', ['error' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'Failed to generate sample defense data: ' . $e->getMessage()];
        }
    }

    public function resetDefenseData(int $adminId): int
    {
        $pdo = db();
        $rows = $pdo->query("SELECT id FROM users WHERE username LIKE 'demo_stu_%' ORDER BY id ASC")->fetchAll(\PDO::FETCH_COLUMN);
        $count = 0;
        foreach ($rows as $uid) {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([(int) $uid]);
            $count++;
        }
        ProgressService::clearCache();
        AuditService::log($adminId, 'demo_data_reset', "Removed $count sample demo student account(s)");
        return $count;
    }
}

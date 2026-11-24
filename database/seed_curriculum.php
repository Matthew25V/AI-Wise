<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/app/bootstrap.php';

$modulesPart1 = require __DIR__ . '/seeds/curriculum_data_modules_1_2.php';
$modulesPart2 = require __DIR__ . '/seeds/curriculum_data_modules_3_5.php';
$modulesData = array_merge($modulesPart1, $modulesPart2);
$assessmentBank = require __DIR__ . '/seeds/assessment_bank_data.php';

$pdo = db();
$pdo->beginTransaction();

try {
    // 1. Seed Grade Levels
    $gradeLevels = [
        ['Grade 11', 'TVL-ICT', 1],
        ['Grade 12', 'TVL-ICT', 2],
    ];
    $gradeStmt = $pdo->prepare(
        'INSERT INTO grade_levels (name, strand, sort_order, is_active)
         VALUES (?, ?, ?, 1)
         ON DUPLICATE KEY UPDATE strand = VALUES(strand), sort_order = VALUES(sort_order)'
    );
    foreach ($gradeLevels as $gl) {
        $gradeStmt->execute($gl);
    }

    $gradeIds = [];
    foreach ($pdo->query('SELECT id, name FROM grade_levels')->fetchAll() as $row) {
        $gradeIds[$row['name']] = (int) $row['id'];
    }

    // 2. Seed Initial Sections
    $initialSections = [
        [$gradeIds['Grade 11'], 'ICT-11A', '2026-2027', 'Grade 11 TVL-ICT Section A - CMDI Bay 2 Campus'],
        [$gradeIds['Grade 11'], 'ICT-11B', '2026-2027', 'Grade 11 TVL-ICT Section B - CMDI Bay 2 Campus'],
        [$gradeIds['Grade 12'], 'ICT-12A', '2026-2027', 'Grade 12 TVL-ICT Section A - CMDI Bay 2 Campus'],
        [$gradeIds['Grade 12'], 'ICT-12B', '2026-2027', 'Grade 12 TVL-ICT Section B - CMDI Bay 2 Campus'],
    ];
    $secStmt = $pdo->prepare(
        'INSERT INTO sections (grade_level_id, name, school_year, description, is_active)
         VALUES (?, ?, ?, ?, 1)
         ON DUPLICATE KEY UPDATE description = VALUES(description)'
    );
    foreach ($initialSections as $sec) {
        $secStmt->execute($sec);
    }

    // 3. Seed Platform Settings
    $defaultSettings = [
        ['platform_name', 'AIWise', 'Public and dashboard platform title'],
        ['platform_tagline', 'Learn. Verify. Think.', 'Core educational philosophy tagline'],
        ['institution_name', 'CARD MRI Development Institute (CMDI), Bay 2 Campus', 'Institution name displayed in headers and PDF reports'],
        ['current_school_year', '2026-2027', 'Default academic school year for new sections'],
        ['passing_score_percent', '70', 'Minimum percentage score required to pass module final assessments'],
        ['ai_integration_mode', 'Curated Offline Mode (Provider-Independent Boundary Ready)', 'Current AI integration status'],
    ];
    $setStmt = $pdo->prepare(
        'INSERT INTO platform_settings (setting_key, setting_value, description)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE description = VALUES(description)'
    );
    foreach ($defaultSettings as $setting) {
        $setStmt->execute($setting);
    }

    // 4. Seed 5 Modules, 15 Lessons, 15 Quizzes (75 Questions), 5 Activities, 5 Assessments (100 Questions), Resources
    foreach ($modulesData as $mod) {
        $modUpsert = $pdo->prepare(
            'INSERT INTO modules (module_number, slug, title, subtitle, description, icon_key, is_published)
             VALUES (?, ?, ?, ?, ?, ?, 1)
             ON DUPLICATE KEY UPDATE
                slug = VALUES(slug),
                title = VALUES(title),
                subtitle = VALUES(subtitle),
                description = VALUES(description),
                icon_key = VALUES(icon_key)'
        );
        $modUpsert->execute([
            $mod['module_number'],
            $mod['slug'],
            $mod['title'],
            $mod['subtitle'],
            $mod['description'],
            $mod['icon_key'],
        ]);

        $modIdStmt = $pdo->prepare('SELECT id FROM modules WHERE module_number = ?');
        $modIdStmt->execute([$mod['module_number']]);
        $moduleId = (int) $modIdStmt->fetchColumn();

        foreach ($mod['lessons'] as $lesson) {
            $lesUpsert = $pdo->prepare(
                'INSERT INTO lessons (
                    module_id, lesson_number, title, introduction, learning_objectives,
                    main_discussion, key_concepts, examples, academic_applications,
                    practical_demonstration, important_takeaways, estimated_minutes, is_published
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
                 ON DUPLICATE KEY UPDATE
                    title = VALUES(title),
                    introduction = VALUES(introduction),
                    learning_objectives = VALUES(learning_objectives),
                    main_discussion = VALUES(main_discussion),
                    key_concepts = VALUES(key_concepts),
                    examples = VALUES(examples),
                    academic_applications = VALUES(academic_applications),
                    practical_demonstration = VALUES(practical_demonstration),
                    important_takeaways = VALUES(important_takeaways),
                    estimated_minutes = VALUES(estimated_minutes)'
            );
            $lesUpsert->execute([
                $moduleId,
                $lesson['lesson_number'],
                $lesson['title'],
                $lesson['introduction'],
                $lesson['learning_objectives'],
                $lesson['main_discussion'],
                $lesson['key_concepts'],
                $lesson['examples'],
                $lesson['academic_applications'],
                $lesson['practical_demonstration'],
                $lesson['important_takeaways'],
                $lesson['estimated_minutes'],
            ]);

            $lesIdStmt = $pdo->prepare('SELECT id FROM lessons WHERE module_id = ? AND lesson_number = ?');
            $lesIdStmt->execute([$moduleId, $lesson['lesson_number']]);
            $lessonId = (int) $lesIdStmt->fetchColumn();

            $quiz = $lesson['quiz'];
            $quizUpsert = $pdo->prepare(
                'INSERT INTO lesson_quizzes (lesson_id, title, instructions)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE title = VALUES(title), instructions = VALUES(instructions)'
            );
            $quizUpsert->execute([$lessonId, $quiz['title'], $quiz['instructions']]);

            $quizIdStmt = $pdo->prepare('SELECT id FROM lesson_quizzes WHERE lesson_id = ?');
            $quizIdStmt->execute([$lessonId]);
            $quizId = (int) $quizIdStmt->fetchColumn();

            $existingQqCountStmt = $pdo->prepare('SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = ?');
            $existingQqCountStmt->execute([$quizId]);
            if ((int) $existingQqCountStmt->fetchColumn() === 0) {
                $qqIns = $pdo->prepare(
                    'INSERT INTO quiz_questions (quiz_id, question_type, question_text, options_json, correct_answer, accepted_answers_json, explanation, sort_order)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                foreach ($quiz['questions'] as $idx => $qq) {
                    $qqIns->execute([
                        $quizId,
                        $qq['question_type'],
                        $qq['question_text'],
                        json_encode($qq['options'], JSON_UNESCAPED_UNICODE),
                        $qq['correct_answer'],
                        json_encode($qq['accepted_answers'], JSON_UNESCAPED_UNICODE),
                        $qq['explanation'],
                        $idx + 1,
                    ]);
                }
            }
        }

        // Seed Practical Activity
        $act = $mod['activity'];
        $actUpsert = $pdo->prepare(
            'INSERT INTO activities (module_id, title, activity_type, instructions, interactive_items_json, reflection_prompt, rubric_notes, max_files, max_file_size_mb, is_required)
             VALUES (?, ?, ?, ?, ?, ?, ?, 3, 10, 1)
             ON DUPLICATE KEY UPDATE
                title = VALUES(title),
                activity_type = VALUES(activity_type),
                instructions = VALUES(instructions),
                interactive_items_json = VALUES(interactive_items_json),
                reflection_prompt = VALUES(reflection_prompt),
                rubric_notes = VALUES(rubric_notes)'
        );
        $actUpsert->execute([
            $moduleId,
            $act['title'],
            $act['activity_type'],
            $act['instructions'],
            json_encode($act['interactive_items'], JSON_UNESCAPED_UNICODE),
            $act['reflection_prompt'],
            $act['rubric_notes'],
        ]);

        // Seed Learning Resources
        $resCountStmt = $pdo->prepare('SELECT COUNT(*) FROM learning_resources WHERE module_id = ?');
        $resCountStmt->execute([$moduleId]);
        if ((int) $resCountStmt->fetchColumn() === 0) {
            $resIns = $pdo->prepare(
                'INSERT INTO learning_resources (module_id, title, resource_type, content) VALUES (?, ?, ?, ?)'
            );
            foreach ($mod['resources'] as $res) {
                $resIns->execute([$moduleId, $res['title'], $res['resource_type'], $res['content']]);
            }
        }

        // Seed Final Assessment & 20-Question Bank
        $assTitle = 'Module ' . $mod['module_number'] . ' Final Assessment: ' . $mod['title'];
        $assInstructions = 'This final assessment selects 10 randomized questions from the Module ' . $mod['module_number']
            . ' question bank. You must score at least 70% (7 out of 10) to satisfy the assessment requirement. You may review explanations after submission and retake the assessment as needed.';
        $assUpsert = $pdo->prepare(
            'INSERT INTO assessments (module_id, title, instructions, question_count, passing_score, is_active)
             VALUES (?, ?, ?, 10, 70.00, 1)
             ON DUPLICATE KEY UPDATE title = VALUES(title), instructions = VALUES(instructions)'
        );
        $assUpsert->execute([$moduleId, $assTitle, $assInstructions]);

        $assIdStmt = $pdo->prepare('SELECT id FROM assessments WHERE module_id = ?');
        $assIdStmt->execute([$moduleId]);
        $assessmentId = (int) $assIdStmt->fetchColumn();

        $bankCountStmt = $pdo->prepare('SELECT COUNT(*) FROM assessment_questions WHERE assessment_id = ?');
        $bankCountStmt->execute([$assessmentId]);
        if ((int) $bankCountStmt->fetchColumn() === 0) {
            $aqIns = $pdo->prepare(
                'INSERT INTO assessment_questions (assessment_id, question_type, topic_label, question_text, options_json, correct_answer, accepted_answers_json, explanation, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)'
            );
            foreach ($assessmentBank[$mod['module_number']] as $aq) {
                $aqIns->execute([
                    $assessmentId,
                    $aq['question_type'],
                    $aq['topic_label'],
                    $aq['question_text'],
                    json_encode($aq['options'], JSON_UNESCAPED_UNICODE),
                    $aq['correct_answer'],
                    json_encode($aq['accepted_answers'], JSON_UNESCAPED_UNICODE),
                    $aq['explanation'],
                ]);
            }
        }
    }

    $pdo->commit();

    $counts = [
        'grade_levels' => (int) $pdo->query('SELECT COUNT(*) FROM grade_levels')->fetchColumn(),
        'sections' => (int) $pdo->query('SELECT COUNT(*) FROM sections')->fetchColumn(),
        'modules' => (int) $pdo->query('SELECT COUNT(*) FROM modules')->fetchColumn(),
        'lessons' => (int) $pdo->query('SELECT COUNT(*) FROM lessons')->fetchColumn(),
        'lesson_quizzes' => (int) $pdo->query('SELECT COUNT(*) FROM lesson_quizzes')->fetchColumn(),
        'quiz_questions' => (int) $pdo->query('SELECT COUNT(*) FROM quiz_questions')->fetchColumn(),
        'activities' => (int) $pdo->query('SELECT COUNT(*) FROM activities')->fetchColumn(),
        'assessments' => (int) $pdo->query('SELECT COUNT(*) FROM assessments')->fetchColumn(),
        'assessment_questions' => (int) $pdo->query('SELECT COUNT(*) FROM assessment_questions')->fetchColumn(),
        'learning_resources' => (int) $pdo->query('SELECT COUNT(*) FROM learning_resources')->fetchColumn(),
    ];

    fwrite(STDOUT, "Curriculum seeded successfully:\n" . json_encode($counts, JSON_PRETTY_PRINT) . "\n");
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Seed failed: ' . $e->getMessage() . "\n");
    exit(1);
}

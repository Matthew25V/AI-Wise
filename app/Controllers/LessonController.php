<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\AssessmentService;
use App\Services\ProgressService;

/**
 * Handles individual educational lessons, practice knowledge checks, and completion persistence.
 */
class LessonController
{
    public function show(string $id): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $lessonId = (int) $id;
        if ($lessonId <= 0) {
            abort_error(404);
        }

        $progress = new ProgressService();
        if (!$progress->canAccessLesson((int) $user['id'], $lessonId)) {
            abort_error(403, 'This lesson is locked. Complete the previous lesson or module requirements first.');
        }

        $pdo = db();
        $stmt = $pdo->prepare(
            'SELECT l.*, m.module_number, m.title AS module_title
             FROM lessons l
             INNER JOIN modules m ON m.id = l.module_id
             WHERE l.id = ? AND l.is_published = 1
             LIMIT 1'
        );
        $stmt->execute([$lessonId]);
        $lesson = $stmt->fetch();
        if (!$lesson) {
            abort_error(404, 'Lesson not found.');
        }

        $moduleState = $progress->getModuleStateForStudent((int) $user['id'], (int) $lesson['module_id']);
        $isCompleted = false;
        $prevLesson = null;
        $nextLesson = null;

        if ($moduleState) {
            $lessonsList = $moduleState['lessons'];
            foreach ($lessonsList as $idx => $item) {
                if ((int) $item['id'] === $lessonId) {
                    $isCompleted = $item['status'] === 'completed';
                    if ($idx > 0) {
                        $prevLesson = $lessonsList[$idx - 1];
                    }
                    if ($idx < count($lessonsList) - 1) {
                        $nextLesson = $lessonsList[$idx + 1];
                    }
                    break;
                }
            }
        }

        // Load practice quiz and student's latest attempt
        $qStmt = $pdo->prepare('SELECT * FROM lesson_quizzes WHERE lesson_id = ? LIMIT 1');
        $qStmt->execute([$lessonId]);
        $quiz = $qStmt->fetch();

        $quizQuestions = [];
        $latestQuizAttempt = null;
        $latestGradedMap = [];

        if ($quiz) {
            $qqStmt = $pdo->prepare('SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY sort_order ASC, id ASC');
            $qqStmt->execute([(int) $quiz['id']]);
            $quizQuestions = $qqStmt->fetchAll();

            $attStmt = $pdo->prepare(
                'SELECT * FROM quiz_attempts WHERE student_id = ? AND quiz_id = ? ORDER BY id DESC LIMIT 1'
            );
            $attStmt->execute([(int) $user['id'], (int) $quiz['id']]);
            $latestQuizAttempt = $attStmt->fetch() ?: null;

            if ($latestQuizAttempt) {
                $decoded = json_decode((string) $latestQuizAttempt['answers_json'], true) ?: [];
                foreach ($decoded as $item) {
                    $latestGradedMap[(int) $item['question_id']] = $item;
                }
            }
        }

        $lessonNote = $progress->getStudentLessonNote((int) $user['id'], $lessonId);

        view('student/lesson_show', [
            'pageTitle' => 'Lesson ' . $lesson['lesson_number'] . ': ' . $lesson['title'],
            'lesson' => $lesson,
            'moduleState' => $moduleState,
            'isCompleted' => $isCompleted,
            'prevLesson' => $prevLesson,
            'nextLesson' => $nextLesson,
            'quiz' => $quiz,
            'quizQuestions' => $quizQuestions,
            'latestQuizAttempt' => $latestQuizAttempt,
            'latestGradedMap' => $latestGradedMap,
            'lessonNote' => $lessonNote,
        ], 'dashboard');
    }

    public function complete(string $id): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $lessonId = (int) $id;
        $progress = new ProgressService();

        if (!$progress->markLessonCompleted((int) $user['id'], $lessonId)) {
            abort_error(403, 'You cannot complete a locked lesson.');
        }

        $stmt = db()->prepare('SELECT module_id, lesson_number FROM lessons WHERE id = ? LIMIT 1');
        $stmt->execute([$lessonId]);
        $les = $stmt->fetch();

        flash('success', 'Lesson ' . ($les['lesson_number'] ?? '') . ' marked as completed!');
        if ($les) {
            $nextStmt = db()->prepare('SELECT id FROM lessons WHERE module_id = ? AND lesson_number = ? LIMIT 1');
            $nextStmt->execute([(int) $les['module_id'], (int) $les['lesson_number'] + 1]);
            $nextId = $nextStmt->fetchColumn();
            if ($nextId) {
                redirect('student/lessons/' . $nextId);
            }
            redirect('student/modules/' . $les['module_id']);
        }
        redirect('student/modules');
    }

    public function submitQuiz(string $id): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $lessonId = (int) $id;
        $progress = new ProgressService();
        if (!$progress->canAccessLesson((int) $user['id'], $lessonId)) {
            abort_error(403, 'You cannot submit a quiz for a locked lesson.');
        }

        $pdo = db();
        $qStmt = $pdo->prepare('SELECT * FROM lesson_quizzes WHERE lesson_id = ? LIMIT 1');
        $qStmt->execute([$lessonId]);
        $quiz = $qStmt->fetch();
        if (!$quiz) {
            abort_error(404);
        }

        $qqStmt = $pdo->prepare('SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY sort_order ASC, id ASC');
        $qqStmt->execute([(int) $quiz['id']]);
        $questions = $qqStmt->fetchAll();

        $submitted = $_POST['answers'] ?? [];
        if (!is_array($submitted)) {
            $submitted = [];
        }

        $assessmentHelper = new AssessmentService();
        $correct = 0;
        $total = count($questions);
        $records = [];

        foreach ($questions as $q) {
            $qid = (int) $q['id'];
            $ans = trim((string) ($submitted[$qid] ?? $submitted[(string) $qid] ?? ''));
            $isCorrect = $assessmentHelper->evaluateAnswer($q, $ans);
            if ($isCorrect) {
                $correct++;
            }
            $records[] = [
                'question_id' => $qid,
                'selected_answer' => $ans,
                'is_correct' => $isCorrect,
            ];
        }

        $score = $total > 0 ? round(($correct / $total) * 100, 2) : 0.0;
        $ins = $pdo->prepare(
            'INSERT INTO quiz_attempts (student_id, quiz_id, score, correct_count, total_questions, answers_json)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            (int) $user['id'],
            (int) $quiz['id'],
            $score,
            $correct,
            $total,
            json_encode($records, JSON_UNESCAPED_UNICODE),
        ]);

        flash('info', "Practice quiz checked: you answered $correct out of $total correctly ($score%). Review the explanations below anytime.");
        redirect('student/lessons/' . $lessonId . '#quiz-section');
    }

    public function saveNote(string $id): void
    {
        $user = AuthMiddleware::requireRole(['student']);
        $lessonId = (int) $id;

        $progress = new ProgressService();
        if (!$progress->canAccessLesson((int) $user['id'], $lessonId)) {
            abort_error(403, 'You cannot save notes on a locked lesson.');
        }

        $isBookmarked = !empty($_POST['is_bookmarked']);
        $noteText = (string) ($_POST['note_text'] ?? '');
        $progress->saveLessonNote((int) $user['id'], $lessonId, $isBookmarked, $noteText);

        flash('success', 'Lesson bookmark and study notes saved.');
        redirect('student/lessons/' . $lessonId . '#study-notes-card');
    }
}

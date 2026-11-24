<?php

declare(strict_types=1);

namespace App\Services;

use Throwable;

/**
 * Handles final module assessment generation (randomized 10-of-20 selection & option shuffling),
 * objective grading, unlimited retakes, and post-submission feedback.
 */
class AssessmentService
{
    public function getAssessmentByModule(int $moduleId): ?array
    {
        $stmt = db()->prepare('SELECT * FROM assessments WHERE module_id = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$moduleId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getStudentAttemptHistory(int $studentId, int $assessmentId): array
    {
        $stmt = db()->prepare(
            'SELECT * FROM assessment_attempts WHERE student_id = ? AND assessment_id = ? ORDER BY attempt_number DESC'
        );
        $stmt->execute([$studentId, $assessmentId]);
        return $stmt->fetchAll();
    }

    /**
     * Start (or resume an in-progress) randomized assessment attempt for a student.
     */
    public function startOrResumeAttempt(int $studentId, int $assessmentId): int
    {
        $pdo = db();

        $assStmt = $pdo->prepare('SELECT * FROM assessments WHERE id = ? LIMIT 1');
        $assStmt->execute([$assessmentId]);
        $assessment = $assStmt->fetch();
        $targetCount = max(1, (int) ($assessment['question_count'] ?? 10));

        $qStmt = $pdo->prepare('SELECT * FROM assessment_questions WHERE assessment_id = ? AND is_active = 1');
        $qStmt->execute([$assessmentId]);
        $bank = $qStmt->fetchAll();

        $selected = $this->cryptoShuffle($bank);
        $selected = array_slice($selected, 0, min($targetCount, count($selected)));

        $presented = [];
        foreach ($selected as $q) {
            $opts = json_decode((string) ($q['options_json'] ?? '[]'), true) ?: [];
            if (in_array($q['question_type'], ['multiple_choice', 'scenario'], true) && count($opts) > 1) {
                $opts = $this->cryptoShuffle($opts);
            }
            $presented[] = [
                'question_id' => (int) $q['id'],
                'question_type' => $q['question_type'],
                'options' => array_values($opts),
            ];
        }

        $pdo->beginTransaction();
        try {
            $inProg = $pdo->prepare(
                "SELECT id FROM assessment_attempts WHERE student_id = ? AND assessment_id = ? AND status = 'in_progress' ORDER BY id DESC LIMIT 1 FOR UPDATE"
            );
            $inProg->execute([$studentId, $assessmentId]);
            $existingId = $inProg->fetchColumn();
            if ($existingId) {
                $pdo->commit();
                return (int) $existingId;
            }

            $maxAttStmt = $pdo->prepare(
                'SELECT COALESCE(MAX(attempt_number), 0) FROM assessment_attempts WHERE student_id = ? AND assessment_id = ? FOR UPDATE'
            );
            $maxAttStmt->execute([$studentId, $assessmentId]);
            $nextNum = (int) $maxAttStmt->fetchColumn() + 1;

            $ins = $pdo->prepare(
                "INSERT INTO assessment_attempts
                 (assessment_id, student_id, attempt_number, status, presented_questions_json, total_questions)
                 VALUES (?, ?, ?, 'in_progress', ?, ?)"
            );
            $ins->execute([
                $assessmentId,
                $studentId,
                $nextNum,
                json_encode($presented, JSON_UNESCAPED_UNICODE),
                count($presented),
            ]);
            $attemptId = (int) $pdo->lastInsertId();
            $pdo->commit();
            return $attemptId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Load sanitized questions for taking an in-progress attempt (never exposes answers or explanations).
     */
    public function getAttemptForTaking(int $attemptId, int $studentId): ?array
    {
        $pdo = db();
        $stmt = $pdo->prepare(
            "SELECT aa.*, a.module_id, a.title AS assessment_title, a.instructions, a.passing_score,
                    m.module_number, m.title AS module_title
             FROM assessment_attempts aa
             INNER JOIN assessments a ON a.id = aa.assessment_id
             INNER JOIN modules m ON m.id = a.module_id
             WHERE aa.id = ? AND aa.student_id = ?
             LIMIT 1"
        );
        $stmt->execute([$attemptId, $studentId]);
        $attempt = $stmt->fetch();
        if (!$attempt) {
            return null;
        }

        $presented = json_decode((string) $attempt['presented_questions_json'], true) ?: [];
        $qIds = array_map(static fn (array $p): int => (int) $p['question_id'], $presented);
        $qMap = [];
        if ($qIds !== []) {
            $in = implode(',', array_fill(0, count($qIds), '?'));
            $qStmt = $pdo->prepare("SELECT id, question_type, topic_label, question_text FROM assessment_questions WHERE id IN ($in)");
            $qStmt->execute($qIds);
            foreach ($qStmt->fetchAll() as $q) {
                $qMap[(int) $q['id']] = $q;
            }
        }

        $questions = [];
        foreach ($presented as $idx => $p) {
            $qid = (int) $p['question_id'];
            if (!isset($qMap[$qid])) {
                continue;
            }
            $questions[] = [
                'index' => $idx + 1,
                'question_id' => $qid,
                'question_type' => $qMap[$qid]['question_type'],
                'topic_label' => $qMap[$qid]['topic_label'],
                'question_text' => $qMap[$qid]['question_text'],
                'options' => $p['options'] ?? [],
            ];
        }

        return [
            'attempt' => $attempt,
            'questions' => $questions,
        ];
    }

    /**
     * Grade and persist a submitted assessment attempt.
     *
     * @return array{ok: bool, error?: string, score_percent?: float, passed?: bool}
     */
    public function submitAttempt(int $attemptId, int $studentId, array $submittedAnswers): array
    {
        $pdo = db();
        $stmt = $pdo->prepare(
            "SELECT aa.*, a.passing_score
             FROM assessment_attempts aa
             INNER JOIN assessments a ON a.id = aa.assessment_id
             WHERE aa.id = ? AND aa.student_id = ?
             LIMIT 1"
        );
        $stmt->execute([$attemptId, $studentId]);
        $attempt = $stmt->fetch();

        if (!$attempt) {
            return ['ok' => false, 'error' => 'Assessment attempt not found.'];
        }
        if ($attempt['status'] === 'submitted') {
            return ['ok' => false, 'error' => 'This assessment attempt has already been submitted.'];
        }

        $presented = json_decode((string) $attempt['presented_questions_json'], true) ?: [];
        $qIds = array_map(static fn (array $p): int => (int) $p['question_id'], $presented);
        if ($qIds === []) {
            return ['ok' => false, 'error' => 'No questions found in this attempt.'];
        }

        $in = implode(',', array_fill(0, count($qIds), '?'));
        $qStmt = $pdo->prepare("SELECT * FROM assessment_questions WHERE id IN ($in)");
        $qStmt->execute($qIds);
        $qMap = [];
        foreach ($qStmt->fetchAll() as $q) {
            $qMap[(int) $q['id']] = $q;
        }

        $correctCount = 0;
        $total = count($presented);
        $gradedRows = [];

        foreach ($presented as $p) {
            $qid = (int) $p['question_id'];
            $q = $qMap[$qid] ?? null;
            if (!$q) {
                continue;
            }
            $rawAns = trim((string) ($submittedAnswers[(string) $qid] ?? $submittedAnswers[$qid] ?? ''));
            $isCorrect = $this->evaluateAnswer($q, $rawAns);
            if ($isCorrect) {
                $correctCount++;
            }
            $gradedRows[] = [
                'question_id' => $qid,
                'selected_answer' => mb_substr($rawAns, 0, 250),
                'is_correct' => $isCorrect ? 1 : 0,
            ];
        }

        $scorePercent = $total > 0 ? round(($correctCount / $total) * 100, 2) : 0.0;
        $passingThreshold = (float) ($attempt['passing_score'] ?? 70.0);
        $passed = $scorePercent >= $passingThreshold ? 1 : 0;

        $pdo->beginTransaction();
        try {
            $ansIns = $pdo->prepare(
                'INSERT INTO assessment_answers (attempt_id, question_id, selected_answer, is_correct)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE selected_answer = VALUES(selected_answer), is_correct = VALUES(is_correct)'
            );
            foreach ($gradedRows as $gr) {
                $ansIns->execute([$attemptId, $gr['question_id'], $gr['selected_answer'], $gr['is_correct']]);
            }

            $upd = $pdo->prepare(
                "UPDATE assessment_attempts
                 SET status = 'submitted', correct_count = ?, total_questions = ?, score_percent = ?, passed = ?, submitted_at = NOW()
                 WHERE id = ?"
            );
            $upd->execute([$correctCount, $total, $scorePercent, $passed, $attemptId]);

            $pdo->commit();
            ProgressService::clearCache($studentId);
            return ['ok' => true, 'score_percent' => $scorePercent, 'passed' => (bool) $passed];
        } catch (Throwable $e) {
            $pdo->rollBack();
            app_log('error', 'Assessment submission failed', ['error' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'Failed to grade and record your assessment attempt.'];
        }
    }

    /**
     * Load graded review for a submitted attempt (only accessible after submission).
     */
    public function getAttemptReview(int $attemptId, array $viewer): ?array
    {
        $pdo = db();
        $stmt = $pdo->prepare(
            "SELECT aa.*, a.module_id, a.title AS assessment_title, a.passing_score,
                    m.module_number, m.title AS module_title,
                    u.full_name AS student_name, se.section_id AS student_section_id
             FROM assessment_attempts aa
             INNER JOIN assessments a ON a.id = aa.assessment_id
             INNER JOIN modules m ON m.id = a.module_id
             INNER JOIN users u ON u.id = aa.student_id
             LEFT JOIN student_enrollments se ON se.student_id = u.id AND se.status = 'active'
             WHERE aa.id = ?
             LIMIT 1"
        );
        $stmt->execute([$attemptId]);
        $attempt = $stmt->fetch();
        if (!$attempt || $attempt['status'] !== 'submitted') {
            return null;
        }

        if ($viewer['role'] === 'student' && (int) $attempt['student_id'] !== (int) $viewer['id']) {
            abort_error(403, 'You cannot view another student\'s assessment results.');
        } elseif ($viewer['role'] === 'teacher') {
            if (empty($attempt['student_section_id'])) {
                abort_error(403);
            }
            $chk = $pdo->prepare('SELECT 1 FROM teacher_assignments WHERE teacher_id = ? AND section_id = ? LIMIT 1');
            $chk->execute([(int) $viewer['id'], (int) $attempt['student_section_id']]);
            if (!$chk->fetchColumn()) {
                abort_error(403, 'You cannot view assessment results outside your assigned sections.');
            }
        }

        $presented = json_decode((string) $attempt['presented_questions_json'], true) ?: [];
        $qIds = array_map(static fn (array $p): int => (int) $p['question_id'], $presented);

        $qMap = [];
        if ($qIds !== []) {
            $in = implode(',', array_fill(0, count($qIds), '?'));
            $qStmt = $pdo->prepare("SELECT * FROM assessment_questions WHERE id IN ($in)");
            $qStmt->execute($qIds);
            foreach ($qStmt->fetchAll() as $q) {
                $qMap[(int) $q['id']] = $q;
            }
        }

        $aStmt = $pdo->prepare('SELECT * FROM assessment_answers WHERE attempt_id = ?');
        $aStmt->execute([$attemptId]);
        $ansMap = [];
        foreach ($aStmt->fetchAll() as $a) {
            $ansMap[(int) $a['question_id']] = $a;
        }

        $items = [];
        $topicsToReview = [];
        foreach ($presented as $idx => $p) {
            $qid = (int) $p['question_id'];
            $q = $qMap[$qid] ?? null;
            if (!$q) {
                continue;
            }
            $ans = $ansMap[$qid] ?? ['selected_answer' => '', 'is_correct' => 0];
            $isCorrect = (int) $ans['is_correct'] === 1;
            if (!$isCorrect && !empty($q['topic_label'])) {
                $topicsToReview[$q['topic_label']] = true;
            }
            $items[] = [
                'index' => $idx + 1,
                'question_id' => $qid,
                'question_type' => $q['question_type'],
                'topic_label' => $q['topic_label'],
                'question_text' => $q['question_text'],
                'selected_answer' => $ans['selected_answer'],
                'correct_answer' => $q['correct_answer'],
                'is_correct' => $isCorrect,
                'explanation' => $q['explanation'],
            ];
        }

        return [
            'attempt' => $attempt,
            'items' => $items,
            'topics_to_review' => array_keys($topicsToReview),
        ];
    }

    public function evaluateAnswer(array $question, string $submitted): bool
    {
        $submittedClean = $this->normalizeAnswer($submitted);
        if ($submittedClean === '') {
            return false;
        }

        $correctClean = $this->normalizeAnswer((string) $question['correct_answer']);
        if ($question['question_type'] !== 'identification') {
            return $submittedClean === $correctClean;
        }

        if ($submittedClean === $correctClean) {
            return true;
        }

        $accepted = json_decode((string) ($question['accepted_answers_json'] ?? '[]'), true) ?: [];
        foreach ($accepted as $variant) {
            if ($submittedClean === $this->normalizeAnswer((string) $variant)) {
                return true;
            }
        }
        return false;
    }

    private function normalizeAnswer(string $val): string
    {
        $val = trim(preg_replace('/\s+/', ' ', $val) ?? $val);
        return mb_strtolower($val);
    }

    private function cryptoShuffle(array $items): array
    {
        $list = array_values($items);
        for ($i = count($list) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$list[$i], $list[$j]] = [$list[$j], $list[$i]];
        }
        return $list;
    }
}

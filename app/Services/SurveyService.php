<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Manages the CMDI Bay 2 Research Pre-Test / Post-Test & Learning Engagement Survey
 * plus aggregated class/platform analytics derived strictly from live database records.
 */
class SurveyService
{
    public const USAGE_FREQUENCIES = [
        'Never',
        'Rarely (1-2x/month)',
        'Sometimes (1-2x/week)',
        'Often (3-4x/week)',
        'Daily',
    ];

    public const COMMON_TOOLS = [
        'ChatGPT',
        'Google Gemini',
        'Microsoft Copilot',
        'Claude',
        'Grammarly / Writing AI',
        'GitHub Copilot / Coding AI',
        'None / Rarely Use',
    ];

    public const ACADEMIC_PURPOSES = [
        'Research & topic outlining',
        'Understanding difficult lessons',
        'Writing clarity & grammar review',
        'Programming & debugging guidance',
        'Exam & quiz self-review',
    ];

    public const AVERAGE_RANGES = [
        'Below 75',
        '75 - 79',
        '80 - 84',
        '85 - 89',
        '90 and above',
    ];

    public function getInstrument(): array
    {
        return [
            'likert_scale' => [
                1 => '1 - Strongly Disagree',
                2 => '2 - Disagree',
                3 => '3 - Neutral',
                4 => '4 - Agree',
                5 => '5 - Strongly Agree',
            ],
            'behavioral' => [
                'beh_1' => 'I attempt class assignments and programming tasks on my own before consulting AI tools.',
                'beh_2' => 'I actively verify technical steps, citations, and code outputs instead of copying them blindly.',
                'beh_3' => 'I follow teacher rules and institutional guidelines on when AI assistance is permitted.',
                'beh_4' => 'I complete lessons, practical tasks, and review exercises consistently on schedule.',
            ],
            'cognitive' => [
                'cog_1' => 'I use AI explanations to deepen my understanding of why concepts or code work.',
                'cog_2' => 'I question whether fluent AI responses might contain hallucinations or missing evidence.',
                'cog_3' => 'I can explain concepts or scripts I submit in my own words without reading from a tool.',
                'cog_4' => 'I refine prompts with clear context, tasks, and constraints rather than relying on vague requests.',
            ],
            'emotional' => [
                'emo_1' => 'I feel confident solving TVL-ICT problems independently even without AI access.',
                'emo_2' => 'I feel genuinely interested and motivated when I master a technical concept myself.',
                'emo_3' => 'I feel comfortable asking teachers for feedback and revising my work to improve.',
                'emo_4' => 'Learning responsible AI skills reduces my anxiety about making mistakes with new tools.',
            ],
            'literacy_items' => [
                [
                    'id' => 'lit_1',
                    'question' => 'Why can Generative AI produce confident-sounding factual errors?',
                    'options' => [
                        'It predicts statistically likely text patterns rather than verifying truth against primary sources.',
                        'It stores every answer in an official school database.',
                        'It always tests code in XAMPP before replying.',
                    ],
                    'answer' => 'It predicts statistically likely text patterns rather than verifying truth against primary sources.',
                ],
                [
                    'id' => 'lit_2',
                    'question' => 'Which prompt habit best protects independent learning during coding labs?',
                    'options' => [
                        'Trying the code yourself first, then asking for a targeted hint on a specific error.',
                        'Asking AI to write the entire project so you can submit immediately.',
                        'Typing one word without context or constraints.',
                    ],
                    'answer' => 'Trying the code yourself first, then asking for a targeted hint on a specific error.',
                ],
                [
                    'id' => 'lit_3',
                    'question' => 'What is the proper way to verify a doubtful statistic or citation from an AI output?',
                    'options' => [
                        'Cross-check independent authoritative sources such as official manuals, textbooks, or journals.',
                        'Ask the exact same chatbot "Are you 100% sure?" and accept its reply.',
                        'Keep the citation because its formatting looks neat.',
                    ],
                    'answer' => 'Cross-check independent authoritative sources such as official manuals, textbooks, or journals.',
                ],
                [
                    'id' => 'lit_4',
                    'question' => 'Which item should NEVER be pasted into an external public AI prompt?',
                    'options' => [
                        'Classmates\' real names, LRNs, grades, or .env database passwords.',
                        'An anonymized example table like "STU_001".',
                        'A conceptual question about CSS Flexbox.',
                    ],
                    'answer' => 'Classmates\' real names, LRNs, grades, or .env database passwords.',
                ],
                [
                    'id' => 'lit_5',
                    'question' => 'In AIWise\'s "Learn. Verify. Think." philosophy, who remains accountable for submitted work?',
                    'options' => [
                        'The student who authored, verified, and submitted the final work.',
                        'Only the AI vendor.',
                        'Nobody.',
                    ],
                    'answer' => 'The student who authored, verified, and submitted the final work.',
                ],
            ],
        ];
    }

    public function getStudentSurveys(int $studentId): array
    {
        $stmt = db()->prepare('SELECT * FROM student_surveys WHERE student_id = ?');
        $stmt->execute([$studentId]);
        $out = ['pre' => null, 'post' => null];
        foreach ($stmt->fetchAll() as $row) {
            $out[$row['survey_type']] = $row;
        }
        return $out;
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function submitSurvey(int $studentId, string $surveyType, array $postData): array
    {
        if (!in_array($surveyType, ['pre', 'post'], true)) {
            return ['ok' => false, 'error' => 'Invalid survey type.'];
        }

        $usageFreq = trim((string) ($postData['usage_frequency'] ?? ''));
        $avgRange = trim((string) ($postData['general_average_range'] ?? ''));
        $tools = array_values(array_filter(array_map('strval', (array) ($postData['common_tools'] ?? []))));
        $purposes = array_values(array_filter(array_map('strval', (array) ($postData['academic_purposes'] ?? []))));

        if (!in_array($usageFreq, self::USAGE_FREQUENCIES, true) || !in_array($avgRange, self::AVERAGE_RANGES, true)) {
            return ['ok' => false, 'error' => 'Please select your AI usage frequency and general average range.'];
        }
        if ($tools === [] || $purposes === []) {
            return ['ok' => false, 'error' => 'Please select at least one AI application and one academic purpose.'];
        }

        $instrument = $this->getInstrument();
        $likertResponses = [];
        $dimScores = [];

        foreach (['behavioral', 'cognitive', 'emotional'] as $dim) {
            $sum = 0;
            $cnt = 0;
            foreach (array_keys($instrument[$dim]) as $qKey) {
                $val = (int) ($postData['likert'][$qKey] ?? 0);
                if ($val < 1 || $val > 5) {
                    return ['ok' => false, 'error' => 'Please rate all engagement statements from 1 to 5.'];
                }
                $likertResponses[$qKey] = $val;
                $sum += $val;
                $cnt++;
            }
            $dimScores[$dim] = $cnt > 0 ? round($sum / $cnt, 2) : 0.0;
        }

        $litResponses = [];
        $litCorrect = 0;
        $litTotal = count($instrument['literacy_items']);
        foreach ($instrument['literacy_items'] as $item) {
            $ans = trim((string) ($postData['literacy'][$item['id']] ?? ''));
            if ($ans === '') {
                return ['ok' => false, 'error' => 'Please answer all 5 AI literacy diagnostic questions.'];
            }
            $litResponses[$item['id']] = $ans;
            if ($ans === $item['answer']) {
                $litCorrect++;
            }
        }
        $litScore = $litTotal > 0 ? round(($litCorrect / $litTotal) * 100, 2) : 0.0;

        $responsesPayload = json_encode([
            'likert' => $likertResponses,
            'literacy' => $litResponses,
        ], JSON_UNESCAPED_UNICODE);

        $stmt = db()->prepare(
            'INSERT INTO student_surveys (
                student_id, survey_type, usage_frequency, common_tools_json, academic_purposes_json,
                general_average_range, behavioral_score, cognitive_score, emotional_score, literacy_score, responses_json, submitted_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
                usage_frequency = VALUES(usage_frequency),
                common_tools_json = VALUES(common_tools_json),
                academic_purposes_json = VALUES(academic_purposes_json),
                general_average_range = VALUES(general_average_range),
                behavioral_score = VALUES(behavioral_score),
                cognitive_score = VALUES(cognitive_score),
                emotional_score = VALUES(emotional_score),
                literacy_score = VALUES(literacy_score),
                responses_json = VALUES(responses_json),
                submitted_at = NOW()'
        );
        $stmt->execute([
            $studentId,
            $surveyType,
            $usageFreq,
            json_encode($tools, JSON_UNESCAPED_UNICODE),
            json_encode($purposes, JSON_UNESCAPED_UNICODE),
            $avgRange,
            $dimScores['behavioral'],
            $dimScores['cognitive'],
            $dimScores['emotional'],
            $litScore,
            $responsesPayload,
        ]);

        return ['ok' => true];
    }

    /**
     * Compute live class/platform analytics for charts and PDF reports.
     */
    public function getAggregatedAnalytics(?array $allowedSectionIds = null): array
    {
        $pdo = db();
        $scopeSql = '';
        $params = [];

        if ($allowedSectionIds !== null) {
            if ($allowedSectionIds === []) {
                return [
                    'student_count' => 0,
                    'pre_count' => 0,
                    'post_count' => 0,
                    'pre_means' => ['behavioral' => 0.0, 'cognitive' => 0.0, 'emotional' => 0.0, 'literacy' => 0.0],
                    'post_means' => ['behavioral' => 0.0, 'cognitive' => 0.0, 'emotional' => 0.0, 'literacy' => 0.0],
                    'usage_breakdown' => [],
                    'module_stats' => [],
                    'survey_rows' => [],
                ];
            }
            $in = implode(',', array_fill(0, count($allowedSectionIds), '?'));
            $scopeSql = " AND se.section_id IN ($in)";
            $params = $allowedSectionIds;
        }

        $stuStmt = $pdo->prepare(
            "SELECT DISTINCT u.id
             FROM users u
             LEFT JOIN student_enrollments se ON se.student_id = u.id AND se.status = 'active'
             WHERE u.role = 'student' AND u.status = 'active' $scopeSql"
        );
        $stuStmt->execute($params);
        $studentIds = array_map('intval', $stuStmt->fetchAll(PDO::FETCH_COLUMN));

        $surveyStmt = $pdo->prepare(
            "SELECT ss.*, u.full_name, u.username, s.name AS section_name, gl.name AS grade_name
             FROM student_surveys ss
             INNER JOIN users u ON u.id = ss.student_id
             LEFT JOIN student_enrollments se ON se.student_id = u.id AND se.status = 'active'
             LEFT JOIN sections s ON s.id = se.section_id
             LEFT JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE u.role = 'student' $scopeSql
             GROUP BY ss.id
             ORDER BY ss.submitted_at DESC"
        );
        $surveyStmt->execute($params);
        $surveyRows = $surveyStmt->fetchAll();

        $preRows = array_values(array_filter($surveyRows, static fn (array $r): bool => $r['survey_type'] === 'pre'));
        $postRows = array_values(array_filter($surveyRows, static fn (array $r): bool => $r['survey_type'] === 'post'));

        $avgCalc = static function (array $rows): array {
            $cnt = count($rows);
            if ($cnt === 0) {
                return ['behavioral' => 0.0, 'cognitive' => 0.0, 'emotional' => 0.0, 'literacy' => 0.0];
            }
            $b = $c = $e = $l = 0.0;
            foreach ($rows as $r) {
                $b += (float) $r['behavioral_score'];
                $c += (float) $r['cognitive_score'];
                $e += (float) $r['emotional_score'];
                $l += (float) $r['literacy_score'];
            }
            return [
                'behavioral' => round($b / $cnt, 2),
                'cognitive' => round($c / $cnt, 2),
                'emotional' => round($e / $cnt, 2),
                'literacy' => round($l / $cnt, 1),
            ];
        };

        $usageCounts = array_fill_keys(self::USAGE_FREQUENCIES, 0);
        $seenStudents = [];
        foreach ($surveyRows as $sr) {
            $sid = (int) $sr['student_id'];
            if (isset($seenStudents[$sid])) {
                continue;
            }
            $seenStudents[$sid] = true;
            $freq = (string) $sr['usage_frequency'];
            $usageCounts[$freq] = ($usageCounts[$freq] ?? 0) + 1;
        }

        // Module completion & assessment pass rates
        $modules = $pdo->query('SELECT id, module_number, title FROM modules WHERE is_published = 1 ORDER BY module_number ASC')->fetchAll();
        $moduleStats = [];
        foreach ($modules as $m) {
            $moduleStats[(int) $m['id']] = [
                'module_number' => (int) $m['module_number'],
                'title' => $m['title'],
                'completed_count' => 0,
                'passed_count' => 0,
                'completion_rate' => 0.0,
                'pass_rate' => 0.0,
            ];
        }

        $progress = new ProgressService();
        $stuTotal = count($studentIds);
        foreach ($studentIds as $sid) {
            $st = $progress->getStudentCurriculumState($sid);
            foreach ($st['modules'] as $m) {
                $mid = (int) $m['id'];
                if (!isset($moduleStats[$mid])) {
                    continue;
                }
                if ($m['is_completed']) {
                    $moduleStats[$mid]['completed_count']++;
                }
                if ($m['assessment_passed']) {
                    $moduleStats[$mid]['passed_count']++;
                }
            }
        }

        foreach ($moduleStats as &$ms) {
            if ($stuTotal > 0) {
                $ms['completion_rate'] = round(($ms['completed_count'] / $stuTotal) * 100, 1);
                $ms['pass_rate'] = round(($ms['passed_count'] / $stuTotal) * 100, 1);
            }
        }
        unset($ms);

        return [
            'student_count' => $stuTotal,
            'pre_count' => count($preRows),
            'post_count' => count($postRows),
            'pre_means' => $avgCalc($preRows),
            'post_means' => $avgCalc($postRows),
            'usage_breakdown' => $usageCounts,
            'module_stats' => array_values($moduleStats),
            'survey_rows' => $surveyRows,
        ];
    }
}

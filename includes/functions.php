<?php
/**
 * Shared Helper Functions for U-Mentor
 */

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function formatFileSize(int $bytes): string
{
    if ($bytes <= 0) {
        return '—';
    }
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}

/**
 * Compute student's overall quiz summary from actual quiz_results records.
 */
function getStudentQuizSummary(PDO $conn, int $userId): array
{
    $stmt = $conn->prepare("
        SELECT
            COUNT(*) AS total_quizzes,
            COALESCE(SUM(score), 0) AS total_marks,
            COALESCE(SUM(CASE WHEN total_questions > 0 THEN total_questions ELSE 5 END), 0) AS total_possible
        FROM quiz_results
        WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $row = $stmt->fetch() ?: ['total_quizzes' => 0, 'total_marks' => 0, 'total_possible' => 0];

    $totalQuizzes = (int)$row['total_quizzes'];
    $totalMarks = (int)$row['total_marks'];
    $totalPossible = (int)$row['total_possible'];
    $averagePct = $totalPossible > 0 ? ($totalMarks / $totalPossible) * 100 : 0.0;

    return [
        'total_quizzes'  => $totalQuizzes,
        'total_marks'    => $totalMarks,
        'total_possible' => $totalPossible,
        'average_pct'    => round($averagePct, 1),
    ];
}

/**
 * Compute per-topic mastery statistics from recorded quiz_attempt_answers.
 * Falls back to weak_topics strings on historical quiz_results if no per-question rows exist yet.
 */
function getStudentTopicStats(PDO $conn, int $userId): array
{
    $stmt = $conn->prepare("
        SELECT
            q.topic,
            COUNT(*) AS total_attempts,
            SUM(a.is_correct) AS correct_count
        FROM quiz_attempt_answers a
        INNER JOIN quiz_results qr ON a.result_id = qr.result_id
        INNER JOIN questions q ON a.question_id = q.question_id
        WHERE qr.user_id = ?
        GROUP BY q.topic
        ORDER BY (SUM(a.is_correct) / COUNT(*)) ASC, q.topic ASC
    ");
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll();

    $stats = [];
    foreach ($rows as $r) {
        $total = (int)$r['total_attempts'];
        $correct = (int)$r['correct_count'];
        $accuracy = $total > 0 ? round(($correct / $total) * 100, 1) : 0.0;
        $stats[] = [
            'topic'    => $r['topic'],
            'correct'  => $correct,
            'total'    => $total,
            'accuracy' => $accuracy,
            'status'   => $accuracy < 60 ? 'Weak' : ($accuracy < 80 ? 'Developing' : 'Strong'),
        ];
    }

    return $stats;
}

/**
 * Return list of weak topic names for the student.
 */
function getStudentWeakTopics(PDO $conn, int $userId): array
{
    $topicStats = getStudentTopicStats($conn, $userId);
    $weak = [];
    foreach ($topicStats as $item) {
        if ($item['accuracy'] < 60) {
            $weak[] = $item['topic'];
        }
    }

    if (empty($weak)) {
        $stmt = $conn->prepare("
            SELECT weak_topics
            FROM quiz_results
            WHERE user_id = ? AND weak_topics IS NOT NULL AND weak_topics != ''
            ORDER BY completed_at DESC
            LIMIT 5
        ");
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll() as $row) {
            foreach (explode(',', $row['weak_topics']) as $part) {
                $t = trim($part);
                if ($t !== '' && !in_array($t, $weak, true)) {
                    $weak[] = $t;
                }
            }
        }
    }

    return $weak;
}

/**
 * Determine a friendly chronotype study-window suggestion.
 */
function getChronotypeRecommendation(string $chronotype): string
{
    switch ($chronotype) {
        case 'Early Bird':
            return 'Recommended focus window: 06:30 – 10:30 (morning peak clarity)';
        case 'Night Owl':
            return 'Recommended focus window: 19:30 – 23:30 (evening deep work)';
        default:
            return 'Recommended focus window: 09:00 – 17:00 (standard daytime blocks)';
    }
}

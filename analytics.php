<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireRole('student');

$userId = currentUserId();

// Fetch full quiz history for logged-in student
$stmt = $conn->prepare("
    SELECT qr.result_id, qr.quiz_id, qr.score, qr.total_questions, qr.weak_topics, qr.completed_at,
           q.title, q.topic, c.course_code,
           (SELECT COUNT(*) FROM quiz_attempt_answers a WHERE a.result_id = qr.result_id) AS has_answers
    FROM quiz_results qr
    INNER JOIN quizzes q ON qr.quiz_id = q.quiz_id
    LEFT JOIN courses c ON q.course_id = c.course_id
    WHERE qr.user_id = ?
    ORDER BY qr.completed_at DESC
");
$stmt->execute([$userId]);
$results = $stmt->fetchAll();

$summary = getStudentQuizSummary($conn, $userId);
$topicStats = getStudentTopicStats($conn, $userId);

$strongTopics = [];
$weakTopics = [];
foreach ($topicStats as $ts) {
    if ($ts['accuracy'] < 60) {
        $weakTopics[] = $ts;
    } elseif ($ts['accuracy'] >= 75) {
        $strongTopics[] = $ts;
    }
}

$averageScore = $summary['average_pct'];
if ($summary['total_quizzes'] === 0) {
    $performanceMsg = 'Complete your first diagnostic quiz to generate personalised learning analytics.';
} elseif ($averageScore >= 80) {
    $performanceMsg = 'Excellent mastery overall! Focus on sustaining your strong topics and reviewing any edge cases.';
} elseif ($averageScore >= 60) {
    $performanceMsg = 'Solid progress! Use the AI Micro-Tutor and Revision Planner to strengthen your sub-60% topics.';
} else {
    $performanceMsg = 'Foundation building stage: start with your weakest topic in the AI Micro-Tutor and schedule daily 30-minute study blocks.';
}

// Prepare chronological Chart.js series (oldest -> newest)
$chronoResults = array_reverse($results);
$trendLabels = [];
$trendScores = [];
foreach ($chronoResults as $idx => $cr) {
    $tq = max(1, (int)$cr['total_questions']);
    $pct = round(((int)$cr['score'] / $tq) * 100, 1);
    $trendLabels[] = date('d M', strtotime($cr['completed_at'])) . ' (#' . ($idx + 1) . ')';
    $trendScores[] = $pct;
}

$topicLabels = [];
$topicValues = [];
$topicColors = [];
foreach ($topicStats as $ts) {
    $topicLabels[] = $ts['topic'];
    $topicValues[] = $ts['accuracy'];
    $topicColors[] = $ts['accuracy'] < 60 ? '#c8323e' : ($ts['accuracy'] >= 80 ? '#146c43' : '#2d54b8');
}

$pageTitle = 'Learning Analytics';
$activePage = 'analytics';
$isAppShell = true;
$useChartJs = true;
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="page-header">
    <div>
        <h1>Learning Analytics</h1>
        <p>Real-time performance trends, strong vs weak topics, and quiz attempt history from your database records.</p>
    </div>
    <a href="quiz.php" class="btn btn-primary">Take Another Quiz</a>
</div>

<section class="card card-hero" aria-labelledby="overall-perf-heading">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px;">
        <div>
            <h2 id="overall-perf-heading" style="margin-bottom: 6px;">Overall Quiz Performance</h2>
            <p style="margin: 0; opacity: 0.92; max-width: 680px;"><?php echo e($performanceMsg); ?></p>
        </div>
        <div style="font-size: 2.6rem; font-weight: 800;">
            <?php echo number_format($averageScore, 1); ?>%
        </div>
    </div>
</section>

<section class="grid-4" aria-label="Analytics key metrics" style="margin-bottom: 22px;">
    <article class="stat-card">
        <span class="stat-label">Quizzes Completed</span>
        <div class="stat-value"><?php echo $summary['total_quizzes']; ?></div>
    </article>
    <article class="stat-card">
        <span class="stat-label">Total Marks Obtained</span>
        <div class="stat-value"><?php echo $summary['total_marks']; ?> / <?php echo $summary['total_possible']; ?></div>
    </article>
    <article class="stat-card">
        <span class="stat-label">Strong Topics (&ge;75%)</span>
        <div class="stat-value"><?php echo count($strongTopics); ?></div>
    </article>
    <article class="stat-card">
        <span class="stat-label">Weak Topics (&lt;60%)</span>
        <div class="stat-value"><?php echo count($weakTopics); ?></div>
    </article>
</section>

<?php if ($summary['total_quizzes'] > 0): ?>
    <div class="grid-2">
        <section class="card" aria-labelledby="trend-chart-heading">
            <h2 id="trend-chart-heading">Performance Trend Over Time</h2>
            <div class="chart-box">
                <canvas id="trendChart" aria-label="Line chart of quiz score percentages over time" role="img"></canvas>
            </div>
        </section>

        <section class="card" aria-labelledby="topic-chart-heading">
            <h2 id="topic-chart-heading">Topic-Level Accuracy (%)</h2>
            <?php if (!empty($topicStats)): ?>
                <div class="chart-box">
                    <canvas id="topicChart" aria-label="Bar chart of accuracy percentage per topic" role="img"></canvas>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>Take a diagnostic quiz with per-question tracking to populate topic-level accuracy charts.</p>
                    <a href="quiz.php" class="btn btn-primary btn-sm">Start Quiz</a>
                </div>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>

<div class="grid-2">
    <section class="card" aria-labelledby="weak-list-heading">
        <h2 id="weak-list-heading">Topics Needing Improvement (&lt;60%)</h2>
        <?php if (!empty($weakTopics)): ?>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <?php foreach ($weakTopics as $wt): ?>
                    <div style="padding: 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--danger-bg);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                            <strong style="color: var(--danger-tx);"><?php echo e($wt['topic']); ?></strong>
                            <span class="badge badge-danger"><?php echo number_format($wt['accuracy'], 1); ?>% (<?php echo (int)$wt['correct']; ?>/<?php echo (int)$wt['total']; ?>)</span>
                        </div>
                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                            <a href="tutor.php?topic=<?php echo urlencode($wt['topic']); ?>" class="btn btn-primary btn-sm">Explain with Micro-Tutor</a>
                            <a href="planner.php?topic=<?php echo urlencode($wt['topic']); ?>" class="btn btn-outline btn-sm">Schedule Revision</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No sub-60% weak topics detected in your tracked question attempts.</p>
            </div>
        <?php endif; ?>
    </section>

    <section class="card" aria-labelledby="strong-list-heading">
        <h2 id="strong-list-heading">Strong Topics (&ge;75%)</h2>
        <?php if (!empty($strongTopics)): ?>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <?php foreach ($strongTopics as $st): ?>
                    <div style="padding: 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--success-bg);">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <strong style="color: var(--success-tx);"><?php echo e($st['topic']); ?></strong>
                            <span class="badge badge-success"><?php echo number_format($st['accuracy'], 1); ?>% (<?php echo (int)$st['correct']; ?>/<?php echo (int)$st['total']; ?>)</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>Score 75% or above in topic questions to earn strong mastery badges.</p>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="card" aria-labelledby="history-heading">
    <h2 id="history-heading">Individual Quiz History</h2>
    <?php if (!empty($results)): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Quiz Title</th>
                        <th>Course</th>
                        <th>Score</th>
                        <th>Percentage</th>
                        <th>Weak Topics</th>
                        <th>Completion Date</th>
                        <th>Review</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $r): ?>
                        <?php
                        $tq = max(1, (int)$r['total_questions']);
                        $pct = round(((int)$r['score'] / $tq) * 100, 1);
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo e($r['title']); ?></strong><br>
                                <span style="font-size: 0.82rem; color: var(--text-600);"><?php echo e($r['topic']); ?></span>
                            </td>
                            <td><?php echo e($r['course_code'] ?: 'General'); ?></td>
                            <td><strong><?php echo (int)$r['score']; ?>/<?php echo $tq; ?></strong></td>
                            <td>
                                <span class="badge <?php echo $pct >= 80 ? 'badge-success' : ($pct >= 60 ? 'badge-warn' : 'badge-danger'); ?>">
                                    <?php echo number_format($pct, 1); ?>%
                                </span>
                            </td>
                            <td><?php echo !empty($r['weak_topics']) ? e($r['weak_topics']) : '—'; ?></td>
                            <td><?php echo e(date('d M Y, H:i', strtotime($r['completed_at']))); ?></td>
                            <td>
                                <?php if ((int)$r['has_answers'] > 0): ?>
                                    <a href="quiz.php?review_id=<?php echo (int)$r['result_id']; ?>" class="btn btn-outline btn-sm">Review</a>
                                <?php else: ?>
                                    <span style="font-size: 0.82rem; color: var(--text-600);">Legacy summary</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>No quiz results recorded yet.</p>
            <a href="quiz.php" class="btn btn-primary btn-sm">Take Your First Quiz</a>
        </div>
    <?php endif; ?>
</section>

<?php if ($summary['total_quizzes'] > 0): ?>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const trendEl = document.getElementById("trendChart");
    if (trendEl && typeof Chart !== "undefined") {
        new Chart(trendEl, {
            type: "line",
            data: {
                labels: <?php echo json_encode($trendLabels); ?>,
                datasets: [{
                    label: "Score (%)",
                    data: <?php echo json_encode($trendScores); ?>,
                    borderColor: "#2d54b8",
                    backgroundColor: "rgba(45, 84, 184, 0.14)",
                    borderWidth: 3,
                    tension: 0.25,
                    fill: true,
                    pointRadius: 5,
                    pointBackgroundColor: "#162852"
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, max: 100, ticks: { callback: v => v + "%" } }
                }
            }
        });
    }

    const topicEl = document.getElementById("topicChart");
    if (topicEl && typeof Chart !== "undefined") {
        new Chart(topicEl, {
            type: "bar",
            data: {
                labels: <?php echo json_encode($topicLabels); ?>,
                datasets: [{
                    label: "Accuracy (%)",
                    data: <?php echo json_encode($topicValues); ?>,
                    backgroundColor: <?php echo json_encode($topicColors); ?>,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, max: 100, ticks: { callback: v => v + "%" } }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

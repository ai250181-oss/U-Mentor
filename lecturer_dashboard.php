<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Strict role restriction: only authenticated lecturers may access this page
requireRole('lecturer');

$lecturerId = currentUserId();
$accessWarning = '';

// Fetch ONLY courses taught by the authenticated lecturer
$coursesStmt = $conn->prepare("
    SELECT course_id, course_code, course_name, description
    FROM courses
    WHERE lecturer_id = ?
    ORDER BY course_code ASC
");
$coursesStmt->execute([$lecturerId]);
$authorisedCourses = $coursesStmt->fetchAll();

$authorisedCourseIds = array_map(static fn($c) => (int)$c['course_id'], $authorisedCourses);

// Optional course filter — strictly verified against lecturer's authorised courses
$selectedCourseId = 0;
if (isset($_GET['course_id']) && $_GET['course_id'] !== '' && (int)$_GET['course_id'] > 0) {
    $requestedId = (int)$_GET['course_id'];
    if (in_array($requestedId, $authorisedCourseIds, true)) {
        $selectedCourseId = $requestedId;
    } else {
        $accessWarning = 'Access denied: you are only authorised to view courses assigned to your lecturer account.';
    }
}

$filterCourseIds = $selectedCourseId > 0 ? [$selectedCourseId] : $authorisedCourseIds;

$enrolledCount = 0;
$assessedStudentsCount = 0;
$classAveragePct = 0.0;
$topicPerformance = [];
$attentionTopics = [];
$studentBreakdown = [];
$interventions = [];

if (!empty($filterCourseIds)) {
    $placeholders = implode(',', array_fill(0, count($filterCourseIds), '?'));

    // 1. Enrolled students in authorised course(s)
    $enrStmt = $conn->prepare("
        SELECT COUNT(DISTINCT student_id)
        FROM course_enrollments
        WHERE course_id IN ($placeholders)
    ");
    $enrStmt->execute($filterCourseIds);
    $enrolledCount = (int)$enrStmt->fetchColumn();

    // 2. Class quiz stats scoped strictly to enrolled students + quizzes of authorised course(s)
    $classStatsStmt = $conn->prepare("
        SELECT
            COUNT(DISTINCT qr.user_id) AS students_assessed,
            COALESCE(SUM(qr.score), 0) AS total_marks,
            COALESCE(SUM(CASE WHEN qr.total_questions > 0 THEN qr.total_questions ELSE 5 END), 0) AS total_possible
        FROM quiz_results qr
        INNER JOIN quizzes q ON qr.quiz_id = q.quiz_id
        INNER JOIN course_enrollments ce ON ce.course_id = q.course_id AND ce.student_id = qr.user_id
        WHERE q.course_id IN ($placeholders)
    ");
    $classStatsStmt->execute($filterCourseIds);
    $cs = $classStatsStmt->fetch() ?: ['students_assessed' => 0, 'total_marks' => 0, 'total_possible' => 0];
    $assessedStudentsCount = (int)$cs['students_assessed'];
    $classAveragePct = (int)$cs['total_possible'] > 0
        ? round(((int)$cs['total_marks'] / (int)$cs['total_possible']) * 100, 1)
        : 0.0;

    // 3. Topic-level performance across authorised courses
    $topicStmt = $conn->prepare("
        SELECT
            qs.topic,
            COUNT(*) AS attempts,
            SUM(a.is_correct) AS correct_count
        FROM quiz_attempt_answers a
        INNER JOIN questions qs ON a.question_id = qs.question_id
        INNER JOIN quizzes q ON qs.quiz_id = q.quiz_id
        INNER JOIN quiz_results qr ON a.result_id = qr.result_id AND qr.quiz_id = q.quiz_id
        INNER JOIN course_enrollments ce ON ce.course_id = q.course_id AND ce.student_id = qr.user_id
        WHERE q.course_id IN ($placeholders)
        GROUP BY qs.topic
        ORDER BY (SUM(a.is_correct) / COUNT(*)) ASC, qs.topic ASC
    ");
    $topicStmt->execute($filterCourseIds);
    foreach ($topicStmt->fetchAll() as $row) {
        $att = (int)$row['attempts'];
        $corr = (int)$row['correct_count'];
        $acc = $att > 0 ? round(($corr / $att) * 100, 1) : 0.0;
        $item = [
            'topic'    => $row['topic'],
            'attempts' => $att,
            'correct'  => $corr,
            'accuracy' => $acc,
        ];
        $topicPerformance[] = $item;
        if ($acc < 70) {
            $attentionTopics[] = $item;
        }
    }

    // 4. Student performance breakdown for authorised classes only
    $stuStmt = $conn->prepare("
        SELECT
            u.user_id,
            u.full_name,
            u.email,
            GROUP_CONCAT(DISTINCT c.course_code ORDER BY c.course_code SEPARATOR ', ') AS courses_list,
            COUNT(qr.result_id) AS attempts_count,
            COALESCE(SUM(qr.score), 0) AS sum_score,
            COALESCE(SUM(CASE WHEN qr.total_questions > 0 THEN qr.total_questions ELSE 5 END), 0) AS sum_possible,
            MAX(qr.completed_at) AS last_attempt
        FROM users u
        INNER JOIN course_enrollments ce ON ce.student_id = u.user_id
        INNER JOIN courses c ON c.course_id = ce.course_id
        LEFT JOIN quizzes q ON q.course_id = c.course_id
        LEFT JOIN quiz_results qr ON qr.user_id = u.user_id AND qr.quiz_id = q.quiz_id
        WHERE ce.course_id IN ($placeholders) AND u.role = 'student'
        GROUP BY u.user_id, u.full_name, u.email
        ORDER BY u.full_name ASC
    ");
    $stuStmt->execute($filterCourseIds);
    foreach ($stuStmt->fetchAll() as $s) {
        $attempts = (int)$s['attempts_count'];
        $avg = ($attempts > 0 && (int)$s['sum_possible'] > 0)
            ? round(((int)$s['sum_score'] / (int)$s['sum_possible']) * 100, 1)
            : null;
        $studentBreakdown[] = [
            'full_name'      => $s['full_name'],
            'email'          => $s['email'],
            'courses_list'   => $s['courses_list'],
            'attempts_count' => $attempts,
            'average_pct'    => $avg,
            'last_attempt'   => $s['last_attempt'],
        ];
    }
}

// 5. Build dynamic suggested teaching interventions from actual class data
if (!empty($attentionTopics)) {
    foreach ($attentionTopics as $at) {
        $interventions[] = [
            'topic'  => $at['topic'],
            'metric' => $at['accuracy'] . '% class accuracy',
            'action' => 'Schedule a 15-minute live walkthrough on ' . $at['topic'] . ' during the next lecture, share worked examples in Learning Materials, and encourage students to schedule targeted revision blocks and retake the Diagnostic Quiz.',
        ];
    }
} elseif ($assessedStudentsCount > 0) {
    $interventions[] = [
        'topic'  => 'Cohort Mastery On Track',
        'metric' => number_format($classAveragePct, 1) . '% class average',
        'action' => 'All assessed topics currently exceed 70% accuracy. Consider introducing higher-order application questions or peer code reviews.',
    ];
} else {
    $interventions[] = [
        'topic'  => 'Awaiting Diagnostic Submissions',
        'metric' => '0 attempts recorded',
        'action' => 'Encourage enrolled students to complete their initial Diagnostic Quiz so topic-level insights can be generated.',
    ];
}

$chartLabels = array_map(static fn($t) => $t['topic'], $topicPerformance);
$chartValues = array_map(static fn($t) => $t['accuracy'], $topicPerformance);
$chartColors = array_map(static fn($t) => $t['accuracy'] < 60 ? '#c8323e' : ($t['accuracy'] < 75 ? '#d98200' : '#146c43'), $topicPerformance);

$pageTitle = 'Lecturer Dashboard';
$activePage = 'lecturer_dashboard';
$isAppShell = true;
$useChartJs = true;
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="page-header">
    <div>
        <h1>Lecturer Class Performance Dashboard</h1>
        <p>Monitor authorised course cohorts, topic mastery, and evidence-based teaching interventions.</p>
    </div>
    <form method="GET" action="lecturer_dashboard.php" style="display: flex; gap: 8px; align-items: center;">
        <label for="course_filter" style="margin: 0; white-space: nowrap;">Authorised Class:</label>
        <select id="course_filter" name="course_id" onchange="this.form.submit()" style="width: auto; min-width: 220px;">
            <option value="0">All My Authorised Courses (<?php echo count($authorisedCourses); ?>)</option>
            <?php foreach ($authorisedCourses as $ac): ?>
                <option value="<?php echo (int)$ac['course_id']; ?>" <?php echo $selectedCourseId === (int)$ac['course_id'] ? 'selected' : ''; ?>>
                    <?php echo e($ac['course_code'] . ' — ' . $ac['course_name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<?php if ($accessWarning !== ''): ?>
    <div class="alert alert-error" role="alert"><?php echo e($accessWarning); ?></div>
<?php endif; ?>

<section class="card card-hero" aria-labelledby="lecturer-welcome">
    <span class="badge badge-info" style="margin-bottom: 8px;">Authorised Lecturer Access Only</span>
    <h2 id="lecturer-welcome" style="margin-bottom: 6px;">Welcome, <?php echo e(currentUserName()); ?></h2>
    <p style="margin: 0; opacity: 0.92;">
        Assigned courses:
        <?php if (!empty($authorisedCourses)): ?>
            <?php echo e(implode(' | ', array_map(static fn($c) => $c['course_code'] . ' (' . $c['course_name'] . ')', $authorisedCourses))); ?>
        <?php else: ?>
            None assigned yet.
        <?php endif; ?>
    </p>
</section>

<section class="grid-4" aria-label="Class overview metrics" style="margin-bottom: 22px;">
    <article class="stat-card">
        <span class="stat-label">Students Enrolled</span>
        <div class="stat-value"><?php echo $enrolledCount; ?></div>
        <div class="stat-sub">Across selected authorised course(s)</div>
    </article>

    <article class="stat-card">
        <span class="stat-label">Students Assessed</span>
        <div class="stat-value"><?php echo $assessedStudentsCount; ?></div>
        <div class="stat-sub">Completed at least 1 course quiz</div>
    </article>

    <article class="stat-card">
        <span class="stat-label">Average Class Score</span>
        <div class="stat-value"><?php echo number_format($classAveragePct, 1); ?>%</div>
        <div class="stat-sub">Calculated from recorded quiz attempts</div>
    </article>

    <article class="stat-card">
        <span class="stat-label">Topics Needing Attention</span>
        <div class="stat-value"><?php echo count($attentionTopics); ?></div>
        <div class="stat-sub">Topics below 70% class accuracy</div>
    </article>
</section>

<div class="grid-2">
    <section class="card" aria-labelledby="class-topic-chart">
        <h2 id="class-topic-chart">Topic-Level Class Performance</h2>
        <?php if (!empty($topicPerformance)): ?>
            <div class="chart-box">
                <canvas id="lecturerTopicChart" aria-label="Bar chart of class accuracy percentage by topic" role="img"></canvas>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No per-question topic attempt records yet for this course filter.</p>
            </div>
        <?php endif; ?>
    </section>

    <section class="card" aria-labelledby="interventions-heading">
        <h2 id="interventions-heading">Suggested Teaching Interventions</h2>
        <div style="display: flex; flex-direction: column; gap: 12px;">
            <?php foreach ($interventions as $inv): ?>
                <article style="border: 1px solid var(--border); border-left: 4px solid var(--blue-600); border-radius: 8px; padding: 14px; background: var(--blue-50);">
                    <div style="display: flex; justify-content: space-between; gap: 8px; flex-wrap: wrap; margin-bottom: 6px;">
                        <strong><?php echo e($inv['topic']); ?></strong>
                        <span class="badge badge-info"><?php echo e($inv['metric']); ?></span>
                    </div>
                    <p style="margin: 0; font-size: 0.92rem;"><?php echo e($inv['action']); ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<section class="card" aria-labelledby="attention-table-heading">
    <h2 id="attention-table-heading">Topic Breakdown &amp; Teaching Attention</h2>
    <?php if (!empty($topicPerformance)): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Topic</th>
                        <th>Total Question Attempts</th>
                        <th>Correct Responses</th>
                        <th>Class Accuracy</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topicPerformance as $tp): ?>
                        <tr>
                            <td><strong><?php echo e($tp['topic']); ?></strong></td>
                            <td><?php echo (int)$tp['attempts']; ?></td>
                            <td><?php echo (int)$tp['correct']; ?></td>
                            <td><?php echo number_format($tp['accuracy'], 1); ?>%</td>
                            <td>
                                <?php if ($tp['accuracy'] < 60): ?>
                                    <span class="badge badge-danger">Needs Immediate Review</span>
                                <?php elseif ($tp['accuracy'] < 70): ?>
                                    <span class="badge badge-warn">Needs Reinforcement</span>
                                <?php else: ?>
                                    <span class="badge badge-success">Satisfactory</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>Topic-level data will populate as students submit diagnostic quizzes in your authorised courses.</p>
        </div>
    <?php endif; ?>
</section>

<section class="card" aria-labelledby="student-breakdown-heading">
    <h2 id="student-breakdown-heading">Student Performance Breakdown (Authorised Classes)</h2>
    <?php if (!empty($studentBreakdown)): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Email</th>
                        <th>Enrolled Course(s)</th>
                        <th>Quiz Attempts</th>
                        <th>Average Score</th>
                        <th>Last Activity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($studentBreakdown as $sb): ?>
                        <tr>
                            <td><strong><?php echo e($sb['full_name']); ?></strong></td>
                            <td><?php echo e($sb['email']); ?></td>
                            <td><span class="badge badge-info"><?php echo e($sb['courses_list']); ?></span></td>
                            <td><?php echo (int)$sb['attempts_count']; ?></td>
                            <td>
                                <?php if ($sb['average_pct'] !== null): ?>
                                    <span class="badge <?php echo $sb['average_pct'] >= 75 ? 'badge-success' : ($sb['average_pct'] >= 60 ? 'badge-warn' : 'badge-danger'); ?>">
                                        <?php echo number_format($sb['average_pct'], 1); ?>%
                                    </span>
                                <?php else: ?>
                                    <span style="color: var(--text-600);">Not assessed yet</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $sb['last_attempt'] ? e(date('d M Y, H:i', strtotime($sb['last_attempt']))) : '—'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>No students are enrolled in your selected authorised courses yet.</p>
        </div>
    <?php endif; ?>
</section>

<?php if (!empty($topicPerformance)): ?>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const el = document.getElementById("lecturerTopicChart");
    if (el && typeof Chart !== "undefined") {
        new Chart(el, {
            type: "bar",
            data: {
                labels: <?php echo json_encode($chartLabels); ?>,
                datasets: [{
                    label: "Class Accuracy (%)",
                    data: <?php echo json_encode($chartValues); ?>,
                    backgroundColor: <?php echo json_encode($chartColors); ?>,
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

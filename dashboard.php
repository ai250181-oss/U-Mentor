<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireRole('student');

$userId = currentUserId();

// Student profile & chronotype
$profileStmt = $conn->prepare("SELECT full_name, email, role, chronotype, created_at FROM users WHERE user_id = ? LIMIT 1");
$profileStmt->execute([$userId]);
$profile = $profileStmt->fetch() ?: [
    'full_name'  => currentUserName(),
    'email'      => $_SESSION['email'] ?? '',
    'role'       => 'student',
    'chronotype' => $_SESSION['chronotype'] ?? 'Standard Day',
];

// Enrolled courses
$courseStmt = $conn->prepare("
    SELECT c.course_code, c.course_name, u.full_name AS lecturer_name
    FROM course_enrollments ce
    INNER JOIN courses c ON ce.course_id = c.course_id
    INNER JOIN users u ON c.lecturer_id = u.user_id
    WHERE ce.student_id = ?
    ORDER BY c.course_code ASC
");
$courseStmt->execute([$userId]);
$enrolledCourses = $courseStmt->fetchAll();

// Learning cycle metrics from actual DB records
$quizSummary = getStudentQuizSummary($conn, $userId);
$topicStats = getStudentTopicStats($conn, $userId);
$weakTopics = getStudentWeakTopics($conn, $userId);

// Materials count
$matCountStmt = $conn->prepare("SELECT COUNT(*) FROM learning_materials WHERE user_id = ?");
$matCountStmt->execute([$userId]);
$materialsCount = (int)$matCountStmt->fetchColumn();

// Recent quiz activity
$recentQuizStmt = $conn->prepare("
    SELECT qr.result_id, qr.score, qr.total_questions, qr.weak_topics, qr.completed_at, q.title, q.topic
    FROM quiz_results qr
    INNER JOIN quizzes q ON qr.quiz_id = q.quiz_id
    WHERE qr.user_id = ?
    ORDER BY qr.completed_at DESC
    LIMIT 5
");
$recentQuizStmt->execute([$userId]);
$recentQuizzes = $recentQuizStmt->fetchAll();

// Upcoming pending study sessions
$upcomingStmt = $conn->prepare("
    SELECT plan_id, title, topic, study_date, start_time, duration_minutes, priority
    FROM study_plans
    WHERE user_id = ? AND status = 'Pending'
    ORDER BY study_date ASC, start_time ASC
    LIMIT 5
");
$upcomingStmt->execute([$userId]);
$upcomingPlans = $upcomingStmt->fetchAll();

$pageTitle = 'Student Dashboard';
$activePage = 'dashboard';
$isAppShell = true;
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="card card-hero">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px;">
        <div>
            <span class="badge badge-info" style="margin-bottom: 8px;">Student Learning Workspace</span>
            <h1 style="margin-bottom: 6px;">Welcome back, <?php echo e($profile['full_name']); ?>!</h1>
            <p style="margin: 0; opacity: 0.92;">
                <?php echo e($profile['email']); ?> &bull;
                Chronotype: <strong><?php echo e($profile['chronotype']); ?></strong>
                (<?php echo e(getChronotypeRecommendation($profile['chronotype'])); ?>)
            </p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="quiz.php" class="btn btn-secondary">Take Diagnostic Quiz</a>
            <a href="tutor.php" class="btn btn-outline" style="border-color: #fff; color: #fff; background: transparent;">Ask AI Micro-Tutor</a>
        </div>
    </div>
</div>

<section class="grid-4" aria-label="Performance summary statistics" style="margin-bottom: 22px;">
    <article class="stat-card">
        <span class="stat-label">Average Quiz Score</span>
        <div class="stat-value"><?php echo number_format($quizSummary['average_pct'], 1); ?>%</div>
        <div class="stat-sub"><?php echo $quizSummary['total_marks']; ?> / <?php echo $quizSummary['total_possible']; ?> total marks</div>
    </article>

    <article class="stat-card">
        <span class="stat-label">Quizzes Completed</span>
        <div class="stat-value"><?php echo $quizSummary['total_quizzes']; ?></div>
        <div class="stat-sub"><a href="analytics.php">View full analytics &rarr;</a></div>
    </article>

    <article class="stat-card">
        <span class="stat-label">Weak Topics Flagged</span>
        <div class="stat-value"><?php echo count($weakTopics); ?></div>
        <div class="stat-sub">Topics below 60% mastery</div>
    </article>

    <article class="stat-card">
        <span class="stat-label">Study Materials &amp; Tasks</span>
        <div class="stat-value"><?php echo $materialsCount; ?> / <?php echo count($upcomingPlans); ?></div>
        <div class="stat-sub">Uploaded files / Upcoming tasks</div>
    </article>
</section>

<div class="grid-2">
    <section class="card" aria-labelledby="weak-topics-heading">
        <h2 id="weak-topics-heading">Weak Topics &amp; Next Actions</h2>
        <?php if (!empty($weakTopics)): ?>
            <p>Based on your quiz attempts, prioritise these topics using the AI Micro-Tutor or Revision Planner:</p>
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <?php foreach ($weakTopics as $topic): ?>
                    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--danger-bg);">
                        <div>
                            <strong style="color: var(--danger-tx);"><?php echo e($topic); ?></strong>
                            <div style="font-size: 0.84rem; color: var(--text-700);">Needs targeted concept review</div>
                        </div>
                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                            <a href="tutor.php?topic=<?php echo urlencode($topic); ?>" class="btn btn-primary btn-sm">Ask Micro-Tutor</a>
                            <a href="planner.php?topic=<?php echo urlencode($topic); ?>" class="btn btn-outline btn-sm">Plan Revision</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p><strong>No weak topics flagged right now.</strong></p>
                <p>Complete a diagnostic quiz to evaluate your mastery across course topics.</p>
                <a href="quiz.php" class="btn btn-primary btn-sm">Start Diagnostic Quiz</a>
            </div>
        <?php endif; ?>
    </section>

    <section class="card" aria-labelledby="topic-mastery-heading">
        <h2 id="topic-mastery-heading">Topic Mastery Overview</h2>
        <?php if (!empty($topicStats)): ?>
            <div style="display: flex; flex-direction: column; gap: 14px;">
                <?php foreach (array_slice($topicStats, 0, 5) as $ts): ?>
                    <?php
                    $fillClass = $ts['accuracy'] < 60 ? 'weak' : ($ts['accuracy'] >= 80 ? 'strong' : '');
                    $badgeClass = $ts['accuracy'] < 60 ? 'badge-danger' : ($ts['accuracy'] >= 80 ? 'badge-success' : 'badge-warn');
                    ?>
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                            <strong><?php echo e($ts['topic']); ?></strong>
                            <span class="badge <?php echo $badgeClass; ?>">
                                <?php echo number_format($ts['accuracy'], 0); ?>% (<?php echo (int)$ts['correct']; ?>/<?php echo (int)$ts['total']; ?>)
                            </span>
                        </div>
                        <div class="progress-track" role="progressbar" aria-valuenow="<?php echo (int)round($ts['accuracy']); ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?php echo e($ts['topic']); ?> mastery">
                            <div class="progress-fill <?php echo $fillClass; ?>" style="width: <?php echo (int)round($ts['accuracy']); ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <p style="margin-top: 14px; margin-bottom: 0;"><a href="analytics.php">See full topic breakdown &rarr;</a></p>
        <?php else: ?>
            <div class="empty-state">
                <p>No topic-level quiz breakdown recorded yet.</p>
                <a href="quiz.php" class="btn btn-secondary btn-sm">Attempt a Quiz</a>
            </div>
        <?php endif; ?>
    </section>
</div>

<div class="grid-2">
    <section class="card" aria-labelledby="recent-activity-heading">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <h2 id="recent-activity-heading" style="margin: 0;">Recent Quiz Activity</h2>
            <a href="analytics.php" class="btn btn-outline btn-sm">All History</a>
        </div>
        <?php if (!empty($recentQuizzes)): ?>
            <div class="table-wrap">
                <table style="min-width: 420px;">
                    <thead>
                        <tr>
                            <th>Quiz</th>
                            <th>Score</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentQuizzes as $rq): ?>
                            <?php $totalQ = max(1, (int)$rq['total_questions']); ?>
                            <tr>
                                <td>
                                    <strong><?php echo e($rq['title']); ?></strong><br>
                                    <span style="font-size: 0.82rem; color: var(--text-600);"><?php echo e($rq['topic']); ?></span>
                                </td>
                                <td><strong><?php echo (int)$rq['score']; ?>/<?php echo $totalQ; ?></strong></td>
                                <td><?php echo e(date('d M Y', strtotime($rq['completed_at']))); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>You have not completed any quizzes yet.</p>
                <a href="quiz.php" class="btn btn-primary btn-sm">Take First Quiz</a>
            </div>
        <?php endif; ?>
    </section>

    <section class="card" aria-labelledby="upcoming-sessions-heading">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <h2 id="upcoming-sessions-heading" style="margin: 0;">Upcoming Study Sessions</h2>
            <a href="planner.php" class="btn btn-outline btn-sm">Open Planner</a>
        </div>
        <?php if (!empty($upcomingPlans)): ?>
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <?php foreach ($upcomingPlans as $plan): ?>
                    <div style="padding: 12px; border: 1px solid var(--border); border-radius: 8px; display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                        <div>
                            <strong><?php echo e($plan['title']); ?></strong>
                            <div style="font-size: 0.84rem; color: var(--text-600);">
                                Topic: <?php echo e($plan['topic']); ?> &bull;
                                <?php echo e($plan['study_date']); ?>
                                <?php if (!empty($plan['start_time'])): ?>
                                    at <?php echo e(substr($plan['start_time'], 0, 5)); ?>
                                <?php endif; ?>
                                (<?php echo (int)$plan['duration_minutes']; ?> mins)
                            </div>
                        </div>
                        <span class="badge <?php echo $plan['priority'] === 'High' ? 'badge-danger' : 'badge-warn'; ?>">
                            <?php echo e($plan['priority']); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No upcoming study tasks scheduled.</p>
                <a href="planner.php" class="btn btn-primary btn-sm">Schedule Revision Task</a>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="card" aria-labelledby="quick-modules-heading">
    <h2 id="quick-modules-heading">Enrolled Courses &amp; Learning Modules</h2>
    <?php if (!empty($enrolledCourses)): ?>
        <p>Enrolled in:
            <?php foreach ($enrolledCourses as $idx => $ec): ?>
                <span class="badge badge-info" style="margin-right: 6px;">
                    <?php echo e($ec['course_code'] . ' — ' . $ec['course_name']); ?>
                </span>
            <?php endforeach; ?>
        </p>
    <?php endif; ?>
    <div class="grid-3">
        <div class="stat-card">
            <h3>Learning Materials</h3>
            <p>Upload, tag, edit, and organise lecture PDFs and slides.</p>
            <a href="materials.php" class="btn btn-primary btn-sm">Open Materials</a>
        </div>
        <div class="stat-card">
            <h3>Diagnostic Quiz</h3>
            <p>Test understanding across topics and review detailed answers.</p>
            <a href="quiz.php" class="btn btn-primary btn-sm">Start Quiz</a>
        </div>
        <div class="stat-card">
            <h3>Learning Analytics</h3>
            <p>Explore performance charts, strong topics, and weak areas.</p>
            <a href="analytics.php" class="btn btn-primary btn-sm">View Analytics</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

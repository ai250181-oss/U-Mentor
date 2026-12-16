<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireRole('student');

$userId = currentUserId();
$error = '';

// Fetch available system quizzes (plus any personal quizzes)
$quizListStmt = $conn->prepare("
    SELECT q.quiz_id, q.title, q.topic, q.description, q.total_questions,
           c.course_code, c.course_name,
           (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = q.quiz_id) AS actual_questions,
           (SELECT qr.score FROM quiz_results qr WHERE qr.quiz_id = q.quiz_id AND qr.user_id = ? ORDER BY qr.completed_at DESC LIMIT 1) AS last_score
    FROM quizzes q
    LEFT JOIN courses c ON q.course_id = c.course_id
    WHERE (q.is_system = 1 OR q.user_id = ?)
      AND EXISTS (SELECT 1 FROM questions qs WHERE qs.quiz_id = q.quiz_id)
    ORDER BY q.quiz_id ASC
");
$quizListStmt->execute([$userId, $userId]);
$availableQuizzes = $quizListStmt->fetchAll();

// Handle Quiz Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_quiz'])) {
    verifyCsrfToken();

    $quizId = (int)($_POST['quiz_id'] ?? 0);
    $answers = $_POST['answers'] ?? [];

    // Verify quiz exists and has questions
    $qStmt = $conn->prepare("SELECT * FROM questions WHERE quiz_id = ? ORDER BY question_id ASC");
    $qStmt->execute([$quizId]);
    $quizQuestions = $qStmt->fetchAll();

    if (empty($quizQuestions)) {
        $error = 'Selected diagnostic quiz could not be found or has no questions.';
    } elseif (!is_array($answers) || count($answers) !== count($quizQuestions)) {
        $error = 'Please answer all ' . count($quizQuestions) . ' questions before submitting.';
    } else {
        $valid = true;
        $score = 0;
        $topicBreakdown = [];
        $attemptRows = [];

        foreach ($quizQuestions as $question) {
            $qid = (int)$question['question_id'];
            $selected = strtoupper(trim((string)($answers[$qid] ?? '')));

            if (!in_array($selected, ['A', 'B', 'C', 'D'], true)) {
                $valid = false;
                break;
            }

            $isCorrect = ($selected === strtoupper($question['correct_option'])) ? 1 : 0;
            if ($isCorrect) {
                $score++;
            }

            $qTopic = $question['topic'];
            if (!isset($topicBreakdown[$qTopic])) {
                $topicBreakdown[$qTopic] = ['correct' => 0, 'total' => 0];
            }
            $topicBreakdown[$qTopic]['total']++;
            $topicBreakdown[$qTopic]['correct'] += $isCorrect;

            $attemptRows[] = [
                'question_id'     => $qid,
                'selected_option' => $selected,
                'is_correct'      => $isCorrect,
            ];
        }

        if (!$valid) {
            $error = 'Invalid option selected. Please review your answers and submit again.';
        } else {
            $weakTopics = [];
            foreach ($topicBreakdown as $topicName => $counts) {
                $acc = $counts['total'] > 0 ? ($counts['correct'] / $counts['total']) * 100 : 0;
                if ($acc < 60) {
                    $weakTopics[] = $topicName;
                }
            }
            $weakTopicsStr = implode(', ', $weakTopics);
            $totalQ = count($quizQuestions);

            $conn->beginTransaction();
            try {
                $insertResult = $conn->prepare("
                    INSERT INTO quiz_results (user_id, quiz_id, score, total_questions, weak_topics, completed_at)
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");
                $insertResult->execute([$userId, $quizId, $score, $totalQ, $weakTopicsStr]);
                $resultId = (int)$conn->lastInsertId();

                $insertAnswer = $conn->prepare("
                    INSERT INTO quiz_attempt_answers (result_id, question_id, selected_option, is_correct)
                    VALUES (?, ?, ?, ?)
                ");
                foreach ($attemptRows as $row) {
                    $insertAnswer->execute([$resultId, $row['question_id'], $row['selected_option'], $row['is_correct']]);
                }

                $conn->commit();
                header("Location: quiz.php?review_id=" . $resultId);
                exit();
            } catch (Throwable $ex) {
                $conn->rollBack();
                error_log("Quiz submission error: " . $ex->getMessage());
                $error = 'Unable to save your quiz result. Please try again.';
            }
        }
    }
}

// Check if reviewing a completed attempt (ownership enforced)
$reviewData = null;
$reviewItems = [];
if (isset($_GET['review_id'])) {
    $reviewId = (int)$_GET['review_id'];
    $revStmt = $conn->prepare("
        SELECT qr.*, q.title, q.topic, c.course_code
        FROM quiz_results qr
        INNER JOIN quizzes q ON qr.quiz_id = q.quiz_id
        LEFT JOIN courses c ON q.course_id = c.course_id
        WHERE qr.result_id = ? AND qr.user_id = ?
        LIMIT 1
    ");
    $revStmt->execute([$reviewId, $userId]);
    $reviewData = $revStmt->fetch();

    if ($reviewData) {
        $ansStmt = $conn->prepare("
            SELECT a.selected_option, a.is_correct, qs.*
            FROM quiz_attempt_answers a
            INNER JOIN questions qs ON a.question_id = qs.question_id
            WHERE a.result_id = ?
            ORDER BY qs.question_id ASC
        ");
        $ansStmt->execute([$reviewId]);
        $reviewItems = $ansStmt->fetchAll();
    }
}

// Check if taking a specific quiz
$activeQuiz = null;
$activeQuestions = [];
if (!$reviewData && isset($_GET['quiz_id'])) {
    $requestedQuizId = (int)$_GET['quiz_id'];
    foreach ($availableQuizzes as $aq) {
        if ((int)$aq['quiz_id'] === $requestedQuizId) {
            $activeQuiz = $aq;
            break;
        }
    }
    if ($activeQuiz) {
        $qStmt = $conn->prepare("SELECT * FROM questions WHERE quiz_id = ? ORDER BY question_id ASC");
        $qStmt->execute([$requestedQuizId]);
        $activeQuestions = $qStmt->fetchAll();
    }
}

// Fetch student's past attempts for the Review table
$pastStmt = $conn->prepare("
    SELECT qr.result_id, qr.quiz_id, qr.score, qr.total_questions, qr.weak_topics, qr.completed_at, q.title,
           (SELECT COUNT(*) FROM quiz_attempt_answers a WHERE a.result_id = qr.result_id) AS has_answers
    FROM quiz_results qr
    INNER JOIN quizzes q ON qr.quiz_id = q.quiz_id
    WHERE qr.user_id = ?
    ORDER BY qr.completed_at DESC
    LIMIT 10
");
$pastStmt->execute([$userId]);
$pastAttempts = $pastStmt->fetchAll();

$pageTitle = 'Diagnostic Quiz';
$activePage = 'quiz';
$isAppShell = true;
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="page-header">
    <div>
        <h1>Diagnostic Quiz</h1>
        <p>Evaluate your concept mastery, detect weak topics automatically, and review detailed feedback.</p>
    </div>
    <div style="display: flex; gap: 10px;">
        <?php if ($activeQuiz || $reviewData): ?>
            <a href="quiz.php" class="btn btn-outline">All Diagnostic Quizzes</a>
        <?php endif; ?>
        <a href="analytics.php" class="btn btn-secondary">View Analytics &rarr;</a>
    </div>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert"><?php echo e($error); ?></div>
<?php endif; ?>

<?php if ($reviewData): ?>
    <?php
    $totalQ = max(1, (int)$reviewData['total_questions']);
    $pct = round(((int)$reviewData['score'] / $totalQ) * 100, 1);
    $weakArr = array_filter(array_map('trim', explode(',', (string)$reviewData['weak_topics'])));
    ?>
    <section class="card card-hero" aria-labelledby="review-result-heading">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px;">
            <div>
                <span class="badge badge-info">Attempt Review</span>
                <h2 id="review-result-heading" style="margin: 8px 0 4px;"><?php echo e($reviewData['title']); ?></h2>
                <p style="margin: 0; opacity: 0.9;">Completed on <?php echo e(date('d M Y, H:i', strtotime($reviewData['completed_at']))); ?></p>
            </div>
            <div style="text-align: right;">
                <div style="font-size: 2.3rem; font-weight: 800; line-height: 1;"><?php echo (int)$reviewData['score']; ?> / <?php echo $totalQ; ?></div>
                <div style="font-size: 1rem; opacity: 0.9;"><?php echo number_format($pct, 1); ?>% Score</div>
            </div>
        </div>
    </section>

    <?php if (!empty($weakArr)): ?>
        <section class="card" aria-labelledby="weak-feedback-heading">
            <h2 id="weak-feedback-heading">Identified Weak Topics</h2>
            <p>You scored below 60% in the following areas. Launch the AI Micro-Tutor or schedule a targeted revision block now:</p>
            <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                <?php foreach ($weakArr as $wt): ?>
                    <div style="padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--danger-bg); display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <strong style="color: var(--danger-tx);"><?php echo e($wt); ?></strong>
                        <a href="tutor.php?topic=<?php echo urlencode($wt); ?>" class="btn btn-primary btn-sm">Ask Micro-Tutor</a>
                        <a href="planner.php?topic=<?php echo urlencode($wt); ?>" class="btn btn-outline btn-sm">Add Study Plan</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php else: ?>
        <div class="alert alert-success">
            Excellent work! You achieved at least 60% across every topic in this diagnostic quiz.
        </div>
    <?php endif; ?>

    <section class="card" aria-labelledby="question-review-heading">
        <h2 id="question-review-heading">Question-by-Question Review</h2>
        <?php if (!empty($reviewItems)): ?>
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <?php foreach ($reviewItems as $idx => $item): ?>
                    <?php
                    $opts = [
                        'A' => $item['option_a'],
                        'B' => $item['option_b'],
                        'C' => $item['option_c'],
                        'D' => $item['option_d'],
                    ];
                    $sel = strtoupper($item['selected_option']);
                    $corr = strtoupper($item['correct_option']);
                    ?>
                    <article style="border: 1px solid var(--border); border-left: 4px solid <?php echo $item['is_correct'] ? 'var(--success-tx)' : 'var(--danger-btn)'; ?>; border-radius: 8px; padding: 16px;">
                        <div style="display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 8px;">
                            <span class="badge badge-info"><?php echo e($item['topic']); ?></span>
                            <span class="badge <?php echo $item['is_correct'] ? 'badge-success' : 'badge-danger'; ?>">
                                <?php echo $item['is_correct'] ? 'Correct' : 'Incorrect'; ?>
                            </span>
                        </div>
                        <h3 style="font-size: 1.02rem; margin-bottom: 10px;">
                            Q<?php echo $idx + 1; ?>. <?php echo e($item['question_text']); ?>
                        </h3>
                        <p style="margin-bottom: 6px;">
                            <strong>Your answer:</strong> <?php echo e($sel . '. ' . ($opts[$sel] ?? '')); ?><br>
                            <strong>Correct answer:</strong> <?php echo e($corr . '. ' . ($opts[$corr] ?? '')); ?>
                        </p>
                        <p style="margin: 0; font-size: 0.92rem; background: var(--blue-50); padding: 10px; border-radius: 6px;">
                            <strong>Explanation:</strong> <?php echo e($item['explanation']); ?>
                        </p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>Detailed question breakdown is available for attempts submitted through the updated diagnostic quiz engine.</p>
        <?php endif; ?>

        <div style="margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="quiz.php?quiz_id=<?php echo (int)$reviewData['quiz_id']; ?>" class="btn btn-primary">Retake This Quiz</a>
            <a href="analytics.php" class="btn btn-secondary">View Updated Analytics</a>
        </div>
    </section>

<?php elseif ($activeQuiz && !empty($activeQuestions)): ?>
    <section class="card" aria-labelledby="active-quiz-title">
        <div class="alert alert-info">
            <?php if (!empty($activeQuiz['course_code'])): ?>
                <strong><?php echo e($activeQuiz['course_code']); ?></strong> &bull;
            <?php endif; ?>
            <strong id="active-quiz-title"><?php echo e($activeQuiz['title']); ?></strong><br>
            Topics covered: <?php echo e($activeQuiz['topic']); ?> &bull; <?php echo count($activeQuestions); ?> Questions
        </div>

        <form method="POST" action="quiz.php?quiz_id=<?php echo (int)$activeQuiz['quiz_id']; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
            <input type="hidden" name="quiz_id" value="<?php echo (int)$activeQuiz['quiz_id']; ?>">

            <?php foreach ($activeQuestions as $idx => $q): ?>
                <?php
                $qid = (int)$q['question_id'];
                $opts = [
                    'A' => $q['option_a'],
                    'B' => $q['option_b'],
                    'C' => $q['option_c'],
                    'D' => $q['option_d'],
                ];
                ?>
                <fieldset style="border: 1px solid var(--border); border-radius: 10px; padding: 18px; margin-bottom: 18px;">
                    <legend style="font-weight: 700; color: var(--navy-900); padding: 0 8px;">
                        Question <?php echo $idx + 1; ?> &mdash; <?php echo e($q['topic']); ?>
                    </legend>
                    <p style="font-weight: 600; color: var(--text-900); margin-top: 6px;"><?php echo e($q['question_text']); ?></p>

                    <?php foreach ($opts as $optKey => $optText): ?>
                        <label class="option-label">
                            <input type="radio"
                                   name="answers[<?php echo $qid; ?>]"
                                   value="<?php echo $optKey; ?>"
                                   required>
                            <span><strong><?php echo $optKey; ?>.</strong> <?php echo e($optText); ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>

            <button type="submit" name="submit_quiz" class="btn btn-primary" style="width: 100%; padding: 14px;">
                Submit Diagnostic Quiz
            </button>
        </form>
    </section>

<?php else: ?>
    <section aria-labelledby="choose-quiz-heading" style="margin-bottom: 24px;">
        <h2 id="choose-quiz-heading" style="margin-bottom: 14px;">Available Diagnostic Quizzes</h2>
        <?php if (!empty($availableQuizzes)): ?>
            <div class="grid-3">
                <?php foreach ($availableQuizzes as $quiz): ?>
                    <article class="card" style="display: flex; flex-direction: column; justify-content: space-between; margin-bottom: 0;">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 10px;">
                                <?php if (!empty($quiz['course_code'])): ?>
                                    <span class="badge badge-info"><?php echo e($quiz['course_code']); ?></span>
                                <?php endif; ?>
                                <span class="badge badge-warn"><?php echo (int)$quiz['actual_questions']; ?> Questions</span>
                            </div>
                            <h3><?php echo e($quiz['title']); ?></h3>
                            <p style="font-size: 0.9rem;"><strong>Topics:</strong> <?php echo e($quiz['topic']); ?></p>
                            <?php if (!empty($quiz['description'])): ?>
                                <p style="font-size: 0.88rem;"><?php echo e($quiz['description']); ?></p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <?php if ($quiz['last_score'] !== null): ?>
                                <p style="font-size: 0.85rem; margin-bottom: 10px;">
                                    Latest score: <strong><?php echo (int)$quiz['last_score']; ?>/<?php echo (int)$quiz['actual_questions']; ?></strong>
                                </p>
                            <?php endif; ?>
                            <a href="quiz.php?quiz_id=<?php echo (int)$quiz['quiz_id']; ?>" class="btn btn-primary" style="width: 100%;">
                                Start Quiz
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No diagnostic quizzes are currently available.</p>
            </div>
        <?php endif; ?>
    </section>

    <section class="card" aria-labelledby="past-attempts-heading">
        <h2 id="past-attempts-heading">Your Recent Quiz Attempts</h2>
        <?php if (!empty($pastAttempts)): ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Quiz Title</th>
                            <th>Score</th>
                            <th>Weak Topics Flagged</th>
                            <th>Completed At</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pastAttempts as $pa): ?>
                            <?php $tq = max(1, (int)$pa['total_questions']); ?>
                            <tr>
                                <td><strong><?php echo e($pa['title']); ?></strong></td>
                                <td><?php echo (int)$pa['score']; ?> / <?php echo $tq; ?></td>
                                <td>
                                    <?php if (!empty($pa['weak_topics'])): ?>
                                        <span class="badge badge-danger"><?php echo e($pa['weak_topics']); ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-success">None flagged</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo e(date('d M Y, H:i', strtotime($pa['completed_at']))); ?></td>
                                <td>
                                    <?php if ((int)$pa['has_answers'] > 0): ?>
                                        <a href="quiz.php?review_id=<?php echo (int)$pa['result_id']; ?>" class="btn btn-outline btn-sm">Review Attempt</a>
                                    <?php else: ?>
                                        <span style="font-size: 0.84rem; color: var(--text-600);">Summary recorded</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>You have not completed any diagnostic quizzes yet. Choose a quiz above to begin!</p>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

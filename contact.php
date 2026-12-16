<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$message = '';
$messageType = '';

$fullName = isLoggedIn() ? currentUserName() : '';
$email = isLoggedIn() ? ($_SESSION['email'] ?? '') : '';
$category = 'General Feedback';
$pageAffected = 'General';
$subject = '';
$bodyText = '';

$validCategories = ['General Feedback', 'Question', 'Usability Issue', 'Accessibility Problem'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $category = $_POST['category'] ?? 'General Feedback';
    $pageAffected = trim($_POST['page_affected'] ?? 'General');
    $subject = trim($_POST['subject'] ?? '');
    $bodyText = trim($_POST['message'] ?? '');

    if (!in_array($category, $validCategories, true)) {
        $category = 'General Feedback';
    }
    if ($pageAffected === '') {
        $pageAffected = 'General';
    }

    if ($fullName === '' || mb_strlen($fullName) < 2) {
        $message = 'Please enter your name.';
        $messageType = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $messageType = 'error';
    } elseif ($subject === '' || $bodyText === '') {
        $message = 'Please complete both the subject and detailed message.';
        $messageType = 'error';
    } else {
        $uid = isLoggedIn() ? currentUserId() : null;
        $stmt = $conn->prepare("
            INSERT INTO feedback (user_id, full_name, email, category, page_affected, subject, message, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'New', NOW())
        ");
        $stmt->execute([$uid, $fullName, $email, $category, $pageAffected, $subject, $bodyText]);

        $message = 'Thank you! Your feedback has been recorded in our Accessible Learning & Feedback Centre.';
        $messageType = 'success';
        $subject = '';
        $bodyText = '';
    }
}

$mySubmissions = [];
if (isLoggedIn()) {
    $subStmt = $conn->prepare("
        SELECT feedback_id, category, page_affected, subject, status, created_at
        FROM feedback
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT 8
    ");
    $subStmt->execute([currentUserId()]);
    $mySubmissions = $subStmt->fetchAll();
}

$pageTitle = 'Contact & Accessible Feedback Centre';
$activePage = 'contact';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main id="main-content" class="page-container" tabindex="-1">
    <section class="page-header">
        <div>
            <span class="badge badge-info" style="margin-bottom: 8px;">SDG 9 Target 9.c &bull; Accessible Learning &amp; Feedback Centre</span>
            <h1>Contact &amp; Feedback Centre</h1>
            <p>Submit general feedback, ask academic platform questions, or report usability and accessibility issues.</p>
        </div>
    </section>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'error'; ?>" role="alert">
            <?php echo e($message); ?>
        </div>
    <?php endif; ?>

    <div class="grid-2" style="align-items: start;">
        <section class="card" aria-labelledby="feedback-form-heading">
            <h2 id="feedback-form-heading">Submit Feedback or Report an Issue</h2>
            <form method="POST" action="contact.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">

                <div class="grid-2">
                    <div class="form-group">
                        <label for="fb_name">Full Name</label>
                        <input type="text" id="fb_name" name="full_name" value="<?php echo e($fullName); ?>" maxlength="100" required>
                    </div>
                    <div class="form-group">
                        <label for="fb_email">Email Address</label>
                        <input type="email" id="fb_email" name="email" value="<?php echo e($email); ?>" maxlength="150" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="fb_category">Submission Category</label>
                        <select id="fb_category" name="category">
                            <?php foreach ($validCategories as $cat): ?>
                                <option value="<?php echo e($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                                    <?php echo e($cat); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="fb_page">Affected Page / Feature</label>
                        <select id="fb_page" name="page_affected">
                            <option value="General" <?php echo $pageAffected === 'General' ? 'selected' : ''; ?>>General Platform</option>
                            <option value="dashboard.php" <?php echo $pageAffected === 'dashboard.php' ? 'selected' : ''; ?>>Student Dashboard</option>
                            <option value="materials.php" <?php echo $pageAffected === 'materials.php' ? 'selected' : ''; ?>>Learning Materials</option>
                            <option value="quiz.php" <?php echo $pageAffected === 'quiz.php' ? 'selected' : ''; ?>>Diagnostic Quiz</option>
                            <option value="analytics.php" <?php echo $pageAffected === 'analytics.php' ? 'selected' : ''; ?>>Learning Analytics</option>
                            <option value="tutor.php" <?php echo $pageAffected === 'tutor.php' ? 'selected' : ''; ?>>AI Micro-Tutor</option>
                            <option value="planner.php" <?php echo $pageAffected === 'planner.php' ? 'selected' : ''; ?>>Revision Planner</option>
                            <option value="lecturer_dashboard.php" <?php echo $pageAffected === 'lecturer_dashboard.php' ? 'selected' : ''; ?>>Lecturer Dashboard</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="fb_subject">Subject</label>
                    <input type="text" id="fb_subject" name="subject" value="<?php echo e($subject); ?>"
                           placeholder="Brief summary of your question or issue" maxlength="150" required>
                </div>

                <div class="form-group">
                    <label for="fb_message">Details</label>
                    <textarea id="fb_message" name="message" rows="5"
                              placeholder="Describe your feedback, browser/device context, or accessibility barrier encountered..." required><?php echo e($bodyText); ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Submit Feedback</button>
            </form>
        </section>

        <div style="display: flex; flex-direction: column; gap: 20px;">
            <section class="card" aria-labelledby="a11y-practices-heading">
                <h2 id="a11y-practices-heading">Implemented Accessibility Practices</h2>
                <p>In line with SDG 9 (Target 9.c), U-Mentor applies the following inclusive web engineering practices:</p>
                <ul>
                    <li><strong>Keyboard Navigation:</strong> Skip-to-content link, Tab-accessible controls, and high-visibility focus rings.</li>
                    <li><strong>Semantic Landmarks:</strong> Structured <code>&lt;header&gt;</code>, <code>&lt;nav&gt;</code>, <code>&lt;main&gt;</code>, <code>&lt;aside&gt;</code>, and <code>&lt;footer&gt;</code> regions.</li>
                    <li><strong>High Contrast &amp; Readable Type:</strong> Deep navy/white contrast with explicit text badges alongside colours.</li>
                    <li><strong>Responsive &amp; Lightweight:</strong> Mobile-friendly navigation drawer and compact assets suitable for low-bandwidth access.</li>
                    <li><strong>Form Clarity:</strong> Explicit <code>&lt;label for&gt;</code> associations and descriptive validation alerts.</li>
                </ul>
            </section>

            <?php if (isLoggedIn()): ?>
                <section class="card" aria-labelledby="my-feedback-heading">
                    <h2 id="my-feedback-heading">Your Submitted Feedback</h2>
                    <?php if (!empty($mySubmissions)): ?>
                        <div class="table-wrap">
                            <table style="min-width: 400px;">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Category</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($mySubmissions as $sub): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo e($sub['subject']); ?></strong><br>
                                                <span style="font-size: 0.8rem; color: var(--text-600);">
                                                    <?php echo e($sub['page_affected']); ?> &bull; <?php echo e(date('d M Y', strtotime($sub['created_at']))); ?>
                                                </span>
                                            </td>
                                            <td><?php echo e($sub['category']); ?></td>
                                            <td>
                                                <span class="badge <?php echo $sub['status'] === 'Reviewed' ? 'badge-success' : 'badge-info'; ?>">
                                                    <?php echo e($sub['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p style="margin: 0;">You have not submitted any feedback reports yet.</p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

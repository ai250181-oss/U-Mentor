<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    redirectByRole(currentUserRole());
}

$message = '';
$messageType = '';
$full_name = '';
$email = '';
$chronotype = 'Standard Day';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $chronotype = $_POST['chronotype'] ?? 'Standard Day';

    if (!in_array($chronotype, ['Early Bird', 'Standard Day', 'Night Owl'], true)) {
        $chronotype = 'Standard Day';
    }

    if ($full_name === '' || mb_strlen($full_name) < 2) {
        $message = 'Please enter your full name (at least 2 characters).';
        $messageType = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $messageType = 'error';
    } elseif (strlen($password) < 8) {
        $message = 'Password must contain at least 8 characters.';
        $messageType = 'error';
    } elseif ($password !== $confirmPassword) {
        $message = 'Password and Confirm Password do not match.';
        $messageType = 'error';
    } else {
        $checkEmail = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $checkEmail->execute([$email]);

        if ($checkEmail->fetch()) {
            $message = 'This email address is already registered.';
            $messageType = 'error';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Public registration always assigns the 'student' role for security.
            $stmt = $conn->prepare(
                "INSERT INTO users (full_name, email, password, role, chronotype)
                 VALUES (?, ?, ?, 'student', ?)"
            );
            $stmt->execute([$full_name, $email, $hashedPassword, $chronotype]);
            $newUserId = (int)$conn->lastInsertId();

            // Enroll new student into the baseline BIC21203 Web Development course if present
            $courseStmt = $conn->prepare("SELECT course_id FROM courses WHERE course_code = 'BIC21203' LIMIT 1");
            $courseStmt->execute();
            $baseCourse = $courseStmt->fetch();
            if ($baseCourse) {
                $enrollStmt = $conn->prepare(
                    "INSERT IGNORE INTO course_enrollments (course_id, student_id) VALUES (?, ?)"
                );
                $enrollStmt->execute([(int)$baseCourse['course_id'], $newUserId]);
            }

            $message = 'Registration successful! You can now sign in with your student account.';
            $messageType = 'success';
            $full_name = '';
            $email = '';
        }
    }
}

$pageTitle = 'Create Student Account';
$activePage = 'register';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main id="main-content" class="auth-wrapper" tabindex="-1">
    <section class="auth-card" aria-labelledby="register-title">
        <h1 id="register-title">Join U-Mentor</h1>
        <p class="auth-subtitle">Create your student account to start your personalised learning cycle.</p>

        <?php if ($message !== ''): ?>
            <div class="alert <?php echo $messageType === 'success' ? 'alert-success' : 'alert-error'; ?>" role="alert">
                <?php echo e($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name"
                       value="<?php echo e($full_name); ?>"
                       placeholder="e.g. Aina Binti Ahmad" maxlength="100" required>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email"
                       value="<?php echo e($email); ?>"
                       placeholder="student@university.edu.my" maxlength="150" required>
            </div>

            <div class="form-group">
                <label for="chronotype">Preferred Study Chronotype</label>
                <select id="chronotype" name="chronotype">
                    <option value="Early Bird" <?php echo $chronotype === 'Early Bird' ? 'selected' : ''; ?>>Early Bird (Morning focus)</option>
                    <option value="Standard Day" <?php echo $chronotype === 'Standard Day' ? 'selected' : ''; ?>>Standard Day (Daytime focus)</option>
                    <option value="Night Owl" <?php echo $chronotype === 'Night Owl' ? 'selected' : ''; ?>>Night Owl (Evening focus)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       placeholder="Minimum 8 characters" minlength="8" required>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password"
                       placeholder="Re-enter your password" minlength="8" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">Create Student Account</button>
        </form>

        <p style="text-align: center; margin-top: 18px; margin-bottom: 6px;">
            Already have an account? <a href="login.php">Login here</a>
        </p>
        <p style="text-align: center; margin: 0;">
            <a href="index.php">Back to Home</a>
        </p>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

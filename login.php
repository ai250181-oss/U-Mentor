<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    redirectByRole(currentUserRole());
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Please enter a valid email address and password.';
    } else {
        $stmt = $conn->prepare("SELECT user_id, full_name, email, password, role FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && in_array($user['role'], ['student', 'lecturer', 'admin'], true) && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            $_SESSION['user_id'] = (int)$user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = strtolower($user['role']);

            redirectByRole($_SESSION['role']);
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Login';
$activePage = 'login';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main id="main-content" class="auth-wrapper" tabindex="-1">
    <section class="auth-card" aria-labelledby="login-title">
        <h1 id="login-title">Welcome Back</h1>
        <p class="auth-subtitle">Sign in to access your U-Mentor workspace.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert">
                <?php echo e($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email"
                       value="<?php echo e($email); ?>"
                       placeholder="Enter your email" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       placeholder="Enter your password" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">Sign In</button>
        </form>

        <div class="alert alert-info" style="margin-top: 20px; font-size: 0.85rem;">
            <strong>Sample Accounts:</strong><br>
            Student: <code>student.demo@u-mentor.edu.my</code> / <code>Student@123</code><br>
            Lecturer: <code>lecturer.demo@u-mentor.edu.my</code> / <code>Lecturer@123</code>
        </div>

        <p style="text-align: center; margin-top: 16px; margin-bottom: 6px;">
            New student? <a href="register.php">Create a student account</a>
        </p>
        <p style="text-align: center; margin: 0;">
            <a href="index.php">Back to Home</a>
        </p>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

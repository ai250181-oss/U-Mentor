<?php
/**
 * Session, CSRF, and Role-Based Access Control Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function csrfToken(): string
{
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals($_SESSION['csrf_token'], $submitted)) {
        http_response_code(403);
        die("Invalid or expired security token. Please refresh the page and try again.");
    }
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0;
}

function currentUserId(): int
{
    return (int)($_SESSION['user_id'] ?? 0);
}

function currentUserName(): string
{
    return (string)($_SESSION['full_name'] ?? 'User');
}

function currentUserRole(): string
{
    return strtolower((string)($_SESSION['role'] ?? 'student'));
}

function redirectByRole(string $role): void
{
    $normalized = strtolower($role);
    if ($normalized === 'admin') {
        header("Location: admin_lecturers.php");
    } elseif ($normalized === 'lecturer') {
        header("Location: lecturer_dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

/**
 * Restrict a page to one or more roles (e.g. ['student'] or ['lecturer']).
 */
function requireRole($allowedRoles): void
{
    requireLogin();
    global $conn;
    $stmt = $conn->prepare("SELECT role FROM users WHERE user_id = ? LIMIT 1");
    $stmt->execute([currentUserId()]);
    $role = $stmt->fetchColumn();
    if (!is_string($role) || !in_array($role, ['student', 'lecturer', 'admin'], true)) {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php');
        exit();
    }
    $_SESSION['role'] = $role;
    $roles = array_map('strtolower', (array)$allowedRoles);
    if (!in_array(currentUserRole(), $roles, true)) {
        http_response_code(403);
        exit("Access denied. <a href='index.php'>Return to home</a>");
    }
}

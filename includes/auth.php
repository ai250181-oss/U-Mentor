<?php
/**
 * Session, CSRF, and Role-Based Access Control Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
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
    if (strtolower($role) === 'lecturer') {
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
    $roles = array_map('strtolower', (array)$allowedRoles);
    if (!in_array(currentUserRole(), $roles, true)) {
        http_response_code(403);
        redirectByRole(currentUserRole());
    }
}

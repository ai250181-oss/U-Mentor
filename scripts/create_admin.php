<?php
/**
 * CLI-Only Administrator Account Provisioning Utility
 *
 * Usage:
 *   php scripts/create_admin.php --name="System Admin" --email="admin@example.edu.my" --password="YourStrongPassword"
 *   or run interactively: php scripts/create_admin.php
 *
 * Security: Refuses web/HTTP execution so administrator registration is never exposed publicly.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden: this administrative setup script can only be executed from the command line.\n");
}

require_once dirname(__DIR__) . '/config/database.php';

$options = getopt('', ['name:', 'email:', 'password:']);
$fullName = trim((string)($options['name'] ?? ''));
$email = trim((string)($options['email'] ?? ''));
$password = (string)($options['password'] ?? '');

if ($fullName === '') {
    echo "Administrator Full Name: ";
    $fullName = trim((string)fgets(STDIN));
}
if ($email === '') {
    echo "Administrator Email: ";
    $email = trim((string)fgets(STDIN));
}
if ($password === '') {
    echo "Administrator Password (min 10 characters): ";
    $password = trim((string)fgets(STDIN));
}

if (mb_strlen($fullName) < 2) {
    fwrite(STDERR, "Error: Full name must be at least 2 characters.\n");
    exit(1);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Error: Please enter a valid email address.\n");
    exit(1);
}
if (strlen($password) < 10) {
    fwrite(STDERR, "Error: Password must be at least 10 characters.\n");
    exit(1);
}

$check = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
$check->execute([$email]);
if ($check->fetch()) {
    fwrite(STDERR, "Error: An account with email '$email' already exists.\n");
    exit(1);
}

$hashed = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'admin')");
$stmt->execute([$fullName, $email, $hashed]);

echo "Administrator account created successfully (user_id: " . $conn->lastInsertId() . ").\n";
echo "Sign in via login.php to access admin_lecturers.php.\n";

<?php
/**
 * U-Mentor Database Configuration
 * Compatible with XAMPP MariaDB/MySQL (default port 3306).
 */

$host = "localhost";
$dbname = "u_mentor";
$username = getenv("UM_DB_USER") ?: "root";
$password = getenv("UM_DB_PASSWORD") ?: "";

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log("U-Mentor DB connection error: " . $e->getMessage());
    http_response_code(500);
    die("Unable to connect to the U-Mentor database. Please verify MySQL is running in XAMPP.");
}

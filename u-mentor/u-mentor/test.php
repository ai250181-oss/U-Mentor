<?php

require_once "config/database.php";

$sql = "SELECT user_id, full_name, email, role FROM users";

$stmt = $conn->query($sql);

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($users as $user) {

    echo "ID: " . $user['user_id'] . "<br>";
    echo "Name: " . $user['full_name'] . "<br>";
    echo "Email: " . $user['email'] . "<br>";
    echo "Role: " . $user['role'] . "<br>";

    echo "<hr>";
}

?>

<?php
session_start();
require_once "config/database.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
        $messageType = "error";

    } else {

        $checkEmail = $conn->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );
        $checkEmail->execute([$email]);

        if ($checkEmail->rowCount() > 0) {
            $message = "This email is already registered.";
            $messageType = "error";

        } else {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO users (full_name, email, password, role)
                 VALUES (?, ?, ?, 'student')"
            );

            $stmt->execute([
                $full_name,
                $email,
                $hashedPassword
            ]);

            $message = "Registration successful! You can now login.";
            $messageType = "success";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | U-Mentor</title>

    <link rel="stylesheet" href="style.css">

    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .register-container {
            background: white;
            width: 100%;
            max-width: 450px;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        .register-container h1 {
            text-align: center;
        }

        .register-container p {
            text-align: center;
            color: #626b7c;
        }

        .register-container button {
            width: 100%;
            margin-top: 10px;
        }

        .error, .success {
            padding: 12px;
            border-radius: 6px;
            text-align: center;
            margin-bottom: 15px;
        }

        .error {
            color: #c62828;
            background: #ffebee;
        }

        .success {
            color: #216e39;
            background: #e8f5e9;
        }
    </style>
</head>

<body>

<div class="register-container">

    <h1>U-Mentor</h1>

    <p>Create your student account</p>

    <?php if ($message != ""): ?>
        <div class="<?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Full Name</label>
        <input type="text"
               name="full_name"
               placeholder="Enter your full name"
               required>

        <label>Email Address</label>
        <input type="email"
               name="email"
               placeholder="Enter your email"
               required>

        <label>Password</label>
        <input type="password"
               name="password"
               placeholder="Minimum 8 characters"
               minlength="8"
               required>

        <button type="submit">Create Account</button>

    </form>

    <p>Already have an account?
        <a href="login.php">Login here</a>
    </p>

    <p><a href="index.php">Back to Home</a></p>

</div>

</body>
</html>

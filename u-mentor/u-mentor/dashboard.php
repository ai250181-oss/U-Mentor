<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$studentName = htmlspecialchars($_SESSION['full_name']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard | U-Mentor</title>

    <link rel="stylesheet" href="style.css">

    <style>
        body {
            margin: 0;
            padding: 0;
            background: #f4f6fb;
        }

        .navbar {
            background: white;
            padding: 20px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .logo {
            color: #354b80;
            font-size: 24px;
            font-weight: bold;
        }

        .logout {
            background: #435da8;
            color: white;
            padding: 10px 18px;
            border-radius: 6px;
            text-decoration: none;
        }

        .dashboard {
            padding: 40px 6%;
        }

        .welcome {
            background: #435da8;
            color: white;
            padding: 35px;
            border-radius: 15px;
            margin-bottom: 35px;
        }

        .welcome h1 {
            color: white;
            margin-top: 0;
        }

        .welcome p {
            line-height: 1.6;
        }

        .section-title {
            color: #263b70;
            margin-bottom: 20px;
        }

        .module-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .module-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: 0.2s;
        }

        .module-card:hover {
            transform: translateY(-4px);
        }

        .module-card h3 {
            color: #354b80;
        }

        .module-card p {
            color: #626b7c;
            line-height: 1.6;
            min-height: 50px;
        }

        .module-card a {
            display: inline-block;
            margin-top: 10px;
            background: #435da8;
            color: white;
            padding: 10px 16px;
            border-radius: 6px;
            text-decoration: none;
        }

        .module-card a:hover {
            background: #304781;
        }

        footer {
            text-align: center;
            padding: 20px;
            color: #777;
        }

        @media (max-width: 600px) {
            .dashboard {
                padding: 25px 5%;
            }

            .welcome {
                padding: 25px;
            }
        }
    </style>
</head>

<body>

    <!-- Navigation Bar -->
    <nav class="navbar">

        <div class="logo">U-Mentor</div>

        <a href="logout.php" class="logout">Logout</a>

    </nav>

    <!-- Dashboard Content -->
    <main class="dashboard">

        <!-- Welcome Section -->
        <section class="welcome">

            <h1>Welcome back, <?php echo $studentName; ?>!</h1>

            <p>
                Ready to continue your learning journey?
                Manage your study materials, practise quizzes
                and monitor your academic progress here.
            </p>

        </section>

        <!-- Learning Modules -->
        <h2 class="section-title">My Learning Dashboard</h2>

        <div class="module-grid">

            <div class="module-card">
                <h3>Learning Materials</h3>
                <p>Upload, view and manage your learning materials.</p>
                <a href="materials.php">Open Module</a>
            </div>

            <div class="module-card">
                <h3>Diagnostic Quiz</h3>
                <p>Test your knowledge and improve your understanding.</p>
                <a href="quiz.php">Start Quiz</a>
            </div>

            <div class="module-card">
                <h3>Learning Analytics</h3>
                <p>Review your quiz scores and monitor your progress.</p>
                <a href="analytics.php">View Analytics</a>
            </div>

            <div class="module-card">
                <h3>AI Micro-Tutor</h3>
                <p>Ask questions and get helpful study explanations.</p>
                <a href="tutor.php">Ask Tutor</a>
            </div>

            <div class="module-card">
                <h3>Study Planner</h3>
                <p>Organise your study tasks and schedule.</p>
                <a href="planner.php">Open Planner</a>
            </div>

        </div>

    </main>

    <footer>
        <p>&copy; 2026 U-Mentor | AI Study Companion & Performance Reporter</p>
    </footer>

</body>
</html>

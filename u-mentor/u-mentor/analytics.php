<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get quiz results for the logged-in student
$stmt = $conn->prepare("
    SELECT q.title, q.topic, qr.score, qr.completed_at
    FROM quiz_results qr
    INNER JOIN quizzes q ON qr.quiz_id = q.quiz_id
    WHERE qr.user_id = ?
    ORDER BY qr.completed_at DESC
");

$stmt->execute([$user_id]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate average score
$totalScore = 0;
$totalQuizzes = count($results);

foreach ($results as $result) {
    $totalScore += $result['score'];
}

$averageScore = $totalQuizzes > 0
    ? ($totalScore / ($totalQuizzes * 5)) * 100
    : 0;

// Determine performance message
if ($averageScore >= 80) {
    $performance = "Excellent performance! Keep it up.";
} elseif ($averageScore >= 60) {
    $performance = "Good progress! Keep practising.";
} elseif ($totalQuizzes > 0) {
    $performance = "Keep learning and improving your skills.";
} else {
    $performance = "Complete your first quiz to see your progress.";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Learning Analytics | U-Mentor</title>

    <link rel="stylesheet" href="style.css">

    <style>
        body {
            margin: 0;
            padding: 0;
            background: #f4f6fb;
        }

        .navbar {
            background: white;
            padding: 20px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #354b80;
        }

        .navbar a {
            text-decoration: none;
            color: #435da8;
            font-weight: bold;
        }

        .container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .heading {
            margin-bottom: 30px;
        }

        .heading h1 {
            color: #263b70;
        }

        .summary-card {
            background: #435da8;
            color: white;
            padding: 30px;
            border-radius: 14px;
            margin-bottom: 25px;
        }

        .summary-card h2 {
            color: white;
            margin-top: 0;
        }

        .average {
            font-size: 42px;
            font-weight: bold;
            margin: 15px 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .stat-card h3 {
            color: #626b7c;
            font-size: 15px;
        }

        .stat-card p {
            color: #354b80;
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 0;
        }

        .history-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow-x: auto;
        }

        .history-card h2 {
            color: #354b80;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e1e5ef;
        }

        th {
            color: #354b80;
            background: #f1f4fc;
        }

        .empty-message {
            text-align: center;
            color: #777;
            padding: 30px;
        }

        .back-link {
            display: inline-block;
            margin: 25px 0;
        }

        footer {
            text-align: center;
            padding: 20px;
            color: #777;
        }

        @media (max-width: 600px) {
            .summary-card {
                padding: 22px;
            }

            .average {
                font-size: 34px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">
    <div class="logo">U-Mentor</div>
    <a href="dashboard.php">Dashboard</a>
</nav>

<main class="container">

    <section class="heading">
        <h1>Learning Analytics</h1>
        <p>Track your quiz performance and monitor your learning progress.</p>
    </section>

    <!-- Average Performance -->
    <section class="summary-card">

        <h2>Overall Performance</h2>

        <div class="average">
            <?php echo number_format($averageScore, 1); ?>%
        </div>

        <p><?php echo htmlspecialchars($performance); ?></p>

    </section>

    <!-- Statistics -->
    <section class="stats-grid">

        <div class="stat-card">
            <h3>Total Quizzes Completed</h3>
            <p><?php echo $totalQuizzes; ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Marks Obtained</h3>
            <p><?php echo $totalScore; ?>/<?php echo $totalQuizzes * 5; ?></p>
        </div>

        <div class="stat-card">
            <h3>Average Score</h3>
            <p><?php echo number_format($averageScore, 1); ?>%</p>
        </div>

    </section>

    <!-- Quiz History -->
    <section class="history-card">

        <h2>Quiz History</h2>

        <?php if ($totalQuizzes > 0): ?>

            <table>

                <thead>
                    <tr>
                        <th>Quiz Title</th>
                        <th>Topic</th>
                        <th>Score</th>
                        <th>Completion Date</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($results as $result): ?>

                        <tr>
                            <td>
                                <?php echo htmlspecialchars($result['title']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($result['topic']); ?>
                            </td>

                            <td>
                                <?php echo (int)$result['score']; ?>/5
                            </td>

                            <td>
                                <?php echo htmlspecialchars($result['completed_at']); ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="empty-message">
                <p>No quiz results available yet.</p>
                <a href="quiz.php">Take Your First Quiz</a>
            </div>

        <?php endif; ?>

    </section>

    <a href="dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>

</main>

<footer>
    <p>&copy; 2026 U-Mentor | AI Study Companion & Performance Reporter</p>
</footer>

</body>
</html>

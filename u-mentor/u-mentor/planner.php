<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "";

function verifyToken() {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Invalid request. Please refresh the page.");
    }
}

// Add study plan
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_plan'])) {

    verifyToken();

    $title = trim($_POST['title']);
    $study_date = $_POST['study_date'];

    if ($title == "" || $study_date == "") {
        $message = "Please complete all required fields.";
        $messageType = "error";

    } else {
        $stmt = $conn->prepare("
            INSERT INTO study_plans
            (user_id, title, study_date, status, created_at)
            VALUES (?, ?, ?, 'Pending', NOW())
        ");

        $stmt->execute([$user_id, $title, $study_date]);

        $message = "Study task added successfully!";
        $messageType = "success";
    }
}

// Update study plan status
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_status'])) {

    verifyToken();

    $plan_id = (int) $_POST['plan_id'];
    $status = $_POST['status'];

    if (in_array($status, ['Pending', 'Completed'], true)) {

        $stmt = $conn->prepare("
            UPDATE study_plans
            SET status = ?
            WHERE plan_id = ? AND user_id = ?
        ");

        $stmt->execute([$status, $plan_id, $user_id]);

        $message = "Study task status updated!";
        $messageType = "success";
    }
}

// Delete study plan
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_plan'])) {

    verifyToken();

    $plan_id = (int) $_POST['plan_id'];

    $stmt = $conn->prepare("
        DELETE FROM study_plans
        WHERE plan_id = ? AND user_id = ?
    ");

    $stmt->execute([$plan_id, $user_id]);

    $message = "Study task deleted successfully!";
    $messageType = "success";
}

// Get student's study plans
$stmt = $conn->prepare("
    SELECT *
    FROM study_plans
    WHERE user_id = ?
    ORDER BY study_date ASC
");

$stmt->execute([$user_id]);
$plans = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$totalPlans = count($plans);
$completedPlans = 0;
$pendingPlans = 0;

foreach ($plans as $plan) {
    if ($plan['status'] == 'Completed') {
        $completedPlans++;
    } else {
        $pendingPlans++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Study Planner | U-Mentor</title>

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

        .planner-card {
            background: white;
            padding: 28px;
            border-radius: 14px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .planner-card h2 {
            color: #354b80;
            margin-top: 0;
        }

        .planner-card form {
            max-width: 100%;
            padding: 0;
            margin: 0;
            box-shadow: none;
        }

        .planner-card button {
            width: 100%;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 22px;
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

        .plan-item {
            border: 1px solid #e1e5ef;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
        }

        .plan-item h3 {
            color: #354b80;
            margin-top: 0;
        }

        .plan-date {
            color: #626b7c;
        }

        .status-pending {
            color: #9a6700;
            background: #fff4d6;
            padding: 5px 10px;
            border-radius: 5px;
        }

        .status-completed {
            color: #216e39;
            background: #e8f5e9;
            padding: 5px 10px;
            border-radius: 5px;
        }

        .plan-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
            margin-top: 15px;
        }

        .plan-actions form {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }

        .plan-actions select {
            width: auto;
            margin: 0;
        }

        .plan-actions button {
            width: auto;
            padding: 9px 14px;
        }

        .delete-btn {
            background: #d9534f;
        }

        .message {
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .success {
            color: #216e39;
            background: #e8f5e9;
        }

        .error {
            color: #c62828;
            background: #ffebee;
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
            .planner-card {
                padding: 20px;
            }

            .plan-actions form {
                width: 100%;
            }

            .plan-actions select {
                flex: 1;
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
        <h1>Study Planner</h1>
        <p>Plan your study activities and organise your learning schedule.</p>
    </section>

    <?php if ($message != ""): ?>
        <div class="message <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- Statistics -->
    <section class="stats-grid">

        <div class="stat-card">
            <h3>Total Tasks</h3>
            <p><?php echo $totalPlans; ?></p>
        </div>

        <div class="stat-card">
            <h3>Pending Tasks</h3>
            <p><?php echo $pendingPlans; ?></p>
        </div>

        <div class="stat-card">
            <h3>Completed Tasks</h3>
            <p><?php echo $completedPlans; ?></p>
        </div>

    </section>

    <!-- Add Study Task -->
    <section class="planner-card">

        <h2>Add New Study Task</h2>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <label>Task Title</label>
            <input type="text" name="title"
                   placeholder="Example: Study Chapter 3"
                   maxlength="150" required>

            <label>Study Date</label>
            <input type="date" name="study_date" required>

            <button type="submit" name="add_plan">
                Add Study Task
            </button>

        </form>

    </section>

    <!-- Study Schedule -->
    <section class="planner-card">

        <h2>My Study Schedule</h2>

        <?php if ($totalPlans > 0): ?>

            <?php foreach ($plans as $plan): ?>

                <div class="plan-item">

                    <h3>
                        <?php echo htmlspecialchars($plan['title']); ?>
                    </h3>

                    <p class="plan-date">
                        Study Date:
                        <?php echo htmlspecialchars($plan['study_date']); ?>
                    </p>

                    <p>
                        Status:

                        <?php if ($plan['status'] == 'Completed'): ?>
                            <span class="status-completed">Completed</span>
                        <?php else: ?>
                            <span class="status-pending">Pending</span>
                        <?php endif; ?>

                    </p>

                    <div class="plan-actions">

                        <form method="POST">

                            <input type="hidden" name="csrf_token"
                                   value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                            <input type="hidden" name="plan_id"
                                   value="<?php echo (int)$plan['plan_id']; ?>">

                            <select name="status">
                                <option value="Pending"
                                    <?php echo $plan['status'] == 'Pending' ? 'selected' : ''; ?>>
                                    Pending
                                </option>

                                <option value="Completed"
                                    <?php echo $plan['status'] == 'Completed' ? 'selected' : ''; ?>>
                                    Completed
                                </option>
                            </select>

                            <button type="submit" name="update_status">
                                Update Status
                            </button>

                        </form>

                        <form method="POST"
                              onsubmit="return confirm('Are you sure you want to delete this task?');">

                            <input type="hidden" name="csrf_token"
                                   value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                            <input type="hidden" name="plan_id"
                                   value="<?php echo (int)$plan['plan_id']; ?>">

                            <button type="submit" name="delete_plan" class="delete-btn">
                                Delete
                            </button>

                        </form>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty-message">
                <p>You have not added any study tasks yet.</p>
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

<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$questions = [
    [
        "question" => "What does HTML stand for?",
        "options" => [
            "A" => "HyperText Markup Language",
            "B" => "HighText Machine Language",
            "C" => "Hyper Transfer Main Language",
            "D" => "Home Tool Markup Language"
        ],
        "answer" => "A"
    ],
    [
        "question" => "Which language is used to style web pages?",
        "options" => [
            "A" => "PHP",
            "B" => "CSS",
            "C" => "SQL",
            "D" => "Java"
        ],
        "answer" => "B"
    ],
    [
        "question" => "Which language makes web pages interactive?",
        "options" => [
            "A" => "HTML",
            "B" => "CSS",
            "C" => "JavaScript",
            "D" => "MySQL"
        ],
        "answer" => "C"
    ],
    [
        "question" => "Which of the following is a database management system?",
        "options" => [
            "A" => "MySQL",
            "B" => "HTML",
            "C" => "CSS",
            "D" => "Photoshop"
        ],
        "answer" => "A"
    ],
    [
        "question" => "What is PHP mainly used for?",
        "options" => [
            "A" => "Designing images",
            "B" => "Server-side programming",
            "C" => "Editing videos",
            "D" => "Creating animations only"
        ],
        "answer" => "B"
    ]
];

$score = null;
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $answers = $_POST['answers'] ?? [];

    if (!is_array($answers) || count($answers) != count($questions)) {
        $error = "Please answer all five questions before submitting.";
    } else {

        $score = 0;
        $validSubmission = true;

        foreach ($questions as $index => $question) {

            $selected = $answers[$index] ?? "";

            if (!is_string($selected) ||
                !array_key_exists($selected, $question['options'])) {
                $validSubmission = false;
                break;
            }

            if ($selected == $question['answer']) {
                $score++;
            }
        }

        if (!$validSubmission) {
            $score = null;
            $error = "Invalid answer detected. Please try again.";

        } else {

            $title = "Basic Web Development Quiz";
            $topic = "HTML, CSS, JavaScript, PHP and MySQL";

            $stmt = $conn->prepare(
                "SELECT quiz_id FROM quizzes
                 WHERE user_id = ? AND title = ? AND topic = ?
                 LIMIT 1"
            );

            $stmt->execute([$user_id, $title, $topic]);
            $quiz = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$quiz) {

                $stmt = $conn->prepare(
                    "INSERT INTO quizzes (user_id, title, topic, created_at)
                     VALUES (?, ?, ?, NOW())"
                );

                $stmt->execute([$user_id, $title, $topic]);

                $quiz_id = $conn->lastInsertId();

            } else {
                $quiz_id = $quiz['quiz_id'];
            }

            $stmt = $conn->prepare(
                "INSERT INTO quiz_results
                 (user_id, quiz_id, score, completed_at)
                 VALUES (?, ?, ?, NOW())"
            );

            $stmt->execute([$user_id, $quiz_id, $score]);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Diagnostic Quiz | U-Mentor</title>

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
            color: #435da8;
            text-decoration: none;
            font-weight: bold;
        }

        .container {
            max-width: 850px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .quiz-heading {
            margin-bottom: 25px;
        }

        .quiz-heading h1 {
            color: #263b70;
        }

        .quiz-info {
            background: #e8edfb;
            padding: 18px;
            border-radius: 10px;
            color: #354b80;
            margin-bottom: 25px;
        }

        .question-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .question-card h3 {
            color: #354b80;
            margin-top: 0;
        }

        .option {
            display: block;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #dce1eb;
            border-radius: 8px;
            cursor: pointer;
        }

        .option:hover {
            background: #f1f4fc;
        }

        .option input {
            width: auto;
            margin: 0 10px 0 0;
        }

        .submit-btn {
            width: 100%;
            padding: 15px;
            font-size: 16px;
        }

        .result-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .result-score {
            font-size: 42px;
            font-weight: bold;
            color: #435da8;
        }

        .error {
            background: #ffebee;
            color: #c62828;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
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
            .question-card {
                padding: 18px;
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

    <div class="quiz-heading">
        <h1>Diagnostic Quiz</h1>
        <p>Test your knowledge and identify areas for improvement.</p>
    </div>

    <div class="quiz-info">
        <strong>Quiz Information</strong>
        <p>Topic: Basic Web Development</p>
        <p>Total Questions: 5</p>
        <p>Each question carries 1 mark.</p>
    </div>

    <?php if ($error != ""): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <?php if ($score !== null): ?>

        <div class="result-card">

            <h2>Quiz Completed!</h2>

            <p>Your Score</p>

            <div class="result-score">
                <?php echo $score; ?>/5
            </div>

            <p>
                <?php
                if ($score == 5) {
                    echo "Excellent! You answered all questions correctly.";
                } elseif ($score >= 3) {
                    echo "Good job! Keep practising to improve.";
                } else {
                    echo "Keep learning! Review your notes and try again.";
                }
                ?>
            </p>

            <a href="quiz.php">Try Again</a>

        </div>

    <?php else: ?>

        <form method="POST">

            <?php foreach ($questions as $index => $question): ?>

                <div class="question-card">

                    <h3>
                        Question <?php echo $index + 1; ?>
                    </h3>

                    <p>
                        <?php echo htmlspecialchars($question['question']); ?>
                    </p>

                    <?php foreach ($question['options'] as $key => $option): ?>

                        <label class="option">

                            <input
                                type="radio"
                                name="answers[<?php echo $index; ?>]"
                                value="<?php echo $key; ?>"
                                required
                            >

                            <?php echo $key . ". " . htmlspecialchars($option); ?>

                        </label>

                    <?php endforeach; ?>

                </div>

            <?php endforeach; ?>

            <button type="submit" class="submit-btn">
                Submit Quiz
            </button>

        </form>

    <?php endif; ?>

    <a href="dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>

</main>

<footer>
    <p>&copy; 2026 U-Mentor | AI Study Companion & Performance Reporter</p>
</footer>

</body>
</html>

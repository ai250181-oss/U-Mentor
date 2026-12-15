<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userName = $_SESSION['full_name'] ?? "Student";

$question = "";
$answer = "";
$selectedTopic = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $question = trim($_POST["question"] ?? "");
    $selectedTopic = $_POST["topic"] ?? "";

    $input = strtolower($question . " " . $selectedTopic);

    if (empty($question) && empty($selectedTopic)) {
        $answer = "Please enter a question or choose a topic first.";
    } elseif (strpos($input, "html") !== false) {
        $answer = "HTML stands for HyperText Markup Language. It is used to structure content on a webpage. Common HTML elements include headings, paragraphs, images, links and forms. Tip: Practise using tags such as <h1>, <p>, <a> and <img>.";
    } elseif (strpos($input, "css") !== false) {
        $answer = "CSS stands for Cascading Style Sheets. It controls the appearance of a webpage, including colours, fonts, spacing and layout. Important topics include selectors, margin, padding, flexbox and responsive design.";
    } elseif (strpos($input, "javascript") !== false || strpos($input, " js ") !== false) {
        $answer = "JavaScript makes webpages interactive. It can respond to user actions, validate forms and update webpage content. Start by learning variables, functions, conditions, loops and DOM manipulation.";
    } elseif (strpos($input, "php") !== false) {
        $answer = "PHP is a server-side programming language. It is commonly used to process forms, manage sessions and communicate with databases. Practise variables, if statements, loops, functions and form handling.";
    } elseif (strpos($input, "mysql") !== false || strpos($input, "database") !== false || strpos($input, "sql") !== false) {
        $answer = "MySQL is a relational database management system. It stores information in tables containing rows and columns. Important SQL commands include SELECT, INSERT, UPDATE and DELETE. Remember to use primary keys and foreign keys to connect related tables.";
    } elseif (strpos($input, "study") !== false || strpos($input, "revision") !== false || strpos($input, "exam") !== false) {
        $answer = "Here are some study tips: 1. Divide your topics into smaller sections. 2. Study for 25 minutes and take a 5-minute break. 3. Practise questions instead of only reading notes. 4. Review difficult topics again. 5. Get enough rest before your examination.";
    } else {
        $answer = "I can help with HTML, CSS, JavaScript, PHP, MySQL and study tips. Try asking a question about one of these topics. For example: What is CSS? or How does a PHP session work?";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Micro-Tutor | U-Mentor</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f7fc;
            color: #243247;
        }

        header {
            background: white;
            padding: 18px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .logo {
            font-size: 23px;
            font-weight: bold;
            color: #2864c5;
        }

        .logo span {
            color: #25344d;
        }

        nav a {
            text-decoration: none;
            color: #526176;
            margin-left: 22px;
            font-size: 14px;
        }

        nav a:hover {
            color: #2864c5;
        }

        .container {
            max-width: 1050px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .welcome {
            margin-bottom: 25px;
        }

        .welcome h1 {
            font-size: 29px;
            margin-bottom: 9px;
        }

        .welcome p {
            color: #718096;
            line-height: 1.6;
        }

        .tutor-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }

        .tutor-heading {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 22px;
        }

        .tutor-icon {
            width: 55px;
            height: 55px;
            border-radius: 14px;
            background: #e8f0ff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
        }

        .tutor-heading h2 {
            font-size: 21px;
            margin-bottom: 5px;
        }

        .tutor-heading p {
            color: #8491a5;
            font-size: 13px;
        }

        .topic-title {
            font-weight: bold;
            margin-bottom: 13px;
        }

        .topics {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 25px;
        }

        .topic-button {
            border: 1px solid #dce5f2;
            background: #f8faff;
            color: #405675;
            border-radius: 25px;
            padding: 10px 17px;
            cursor: pointer;
            font-size: 13px;
        }

        .topic-button:hover,
        .topic-button.active {
            background: #2864c5;
            color: white;
            border-color: #2864c5;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 10px;
        }

        textarea {
            width: 100%;
            min-height: 120px;
            border: 1px solid #dce3ee;
            border-radius: 10px;
            padding: 15px;
            font-size: 14px;
            resize: vertical;
            outline: none;
        }

        textarea:focus {
            border-color: #2864c5;
        }

        .submit-button {
            background: #2864c5;
            color: white;
            border: none;
            padding: 13px 25px;
            border-radius: 9px;
            margin-top: 15px;
            cursor: pointer;
            font-weight: bold;
        }

        .submit-button:hover {
            background: #1e4f9f;
        }

        .answer-card {
            background: #f0f5ff;
            border-left: 4px solid #2864c5;
            padding: 22px;
            border-radius: 10px;
            margin-top: 25px;
        }

        .answer-card h3 {
            margin-bottom: 12px;
            color: #2459ad;
        }

        .answer-card p {
            line-height: 1.8;
            color: #43536b;
            white-space: pre-line;
        }

        .tips {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }

        .tip-card {
            background: white;
            padding: 22px;
            border-radius: 13px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .tip-card .emoji {
            font-size: 25px;
            margin-bottom: 12px;
        }

        .tip-card h3 {
            font-size: 15px;
            margin-bottom: 8px;
        }

        .tip-card p {
            color: #8491a5;
            font-size: 13px;
            line-height: 1.6;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #8a96a8;
            font-size: 13px;
        }

        @media (max-width: 700px) {
            header {
                flex-direction: column;
                gap: 15px;
            }

            nav a {
                margin: 0 7px;
            }

            .tips {
                grid-template-columns: 1fr;
            }

            .tutor-card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<header>
    <div class="logo">U-<span>Mentor</span></div>

    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="materials.php">Materials</a>
        <a href="planner.php">Planner</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<div class="container">

    <div class="welcome">
        <h1>AI Micro-Tutor</h1>
        <p>Hello, <?= htmlspecialchars($userName) ?>! Ask questions and get quick learning support.</p>
    </div>

    <div class="tutor-card">

        <div class="tutor-heading">
            <div class="tutor-icon">🤖</div>
            <div>
                <h2>Your Learning Assistant</h2>
                <p>Choose a topic or type your question below.</p>
            </div>
        </div>

        <form method="POST" action="">

            <p class="topic-title">Explore a topic</p>

            <div class="topics">
                <button type="button" class="topic-button" onclick="chooseTopic('HTML')">HTML</button>
                <button type="button" class="topic-button" onclick="chooseTopic('CSS')">CSS</button>
                <button type="button" class="topic-button" onclick="chooseTopic('JavaScript')">JavaScript</button>
                <button type="button" class="topic-button" onclick="chooseTopic('PHP')">PHP</button>
                <button type="button" class="topic-button" onclick="chooseTopic('MySQL')">MySQL</button>
                <button type="button" class="topic-button" onclick="chooseTopic('Study Tips')">Study Tips</button>
            </div>

            <label for="question">Your question</label>

            <textarea
                id="question"
                name="question"
                placeholder="Example: What is the difference between HTML and CSS?"
            ><?= htmlspecialchars($question) ?></textarea>

            <input type="hidden" name="topic" id="topic">

            <button type="submit" class="submit-button">
                Ask Tutor →
            </button>

        </form>

        <?php if (!empty($answer)): ?>
            <div class="answer-card">
                <h3>🤖 Tutor's Answer</h3>
                <p><?= htmlspecialchars($answer) ?></p>
            </div>
        <?php endif; ?>

    </div>

    <h2 style="margin-bottom:18px;">Study Tips</h2>

    <div class="tips">

        <div class="tip-card">
            <div class="emoji">📚</div>
            <h3>Study Consistently</h3>
            <p>Spend a little time studying every day to improve your understanding.</p>
        </div>

        <div class="tip-card">
            <div class="emoji">🎯</div>
            <h3>Set Small Goals</h3>
            <p>Break difficult topics into smaller tasks that are easier to complete.</p>
        </div>

        <div class="tip-card">
            <div class="emoji">💡</div>
            <h3>Practise Regularly</h3>
            <p>Test your knowledge by answering questions and practising coding.</p>
        </div>

    </div>

</div>

<footer>
    © 2026 U-Mentor | AI Study Companion & Performance Reporter
</footer>

<script>
    function chooseTopic(topic) {
        document.getElementById("topic").value = topic;

        const questionBox = document.getElementById("question");

        if (topic === "Study Tips") {
            questionBox.value = "Give me some study tips for my exams.";
        } else {
            questionBox.value = "Can you explain " + topic + " to me?";
        }

        document.querySelectorAll(".topic-button").forEach(button => {
            button.classList.remove("active");

            if (button.textContent.trim() === topic) {
                button.classList.add("active");
            }
        });
    }
</script>

</body>
</html>

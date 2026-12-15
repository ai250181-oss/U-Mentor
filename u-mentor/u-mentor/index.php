
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>U-Mentor | AI Study Companion</title>

    <link rel="stylesheet" href="style.css">

    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background: #f4f6fb;
        }

        .navbar {
            background: white;
            padding: 20px 8%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            color: #354b80;
        }

        .nav-links a {
            margin-left: 20px;
            text-decoration: none;
            color: #354b80;
            font-weight: bold;
        }

        .hero {
            min-height: 75vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 40px 20px;
        }

        .hero-content {
            max-width: 750px;
        }

        .hero h1 {
            font-size: 45px;
            color: #263b70;
            margin-bottom: 20px;
        }

        .hero p {
            font-size: 18px;
            color: #626b7c;
            line-height: 1.7;
        }

        .hero-buttons {
            margin-top: 30px;
        }

        .btn {
            display: inline-block;
            padding: 14px 28px;
            margin: 8px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
        }

        .btn-primary {
            background: #435da8;
            color: white;
        }

        .btn-secondary {
            background: white;
            color: #435da8;
            border: 1px solid #435da8;
        }

        .features {
            padding: 50px 8%;
            text-align: center;
        }

        .features h2 {
            color: #263b70;
            margin-bottom: 30px;
        }

        .feature-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .feature-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .feature-card h3 {
            color: #354b80;
        }

        .feature-card p {
            color: #626b7c;
            line-height: 1.6;
        }

        footer {
            background: #263b70;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }

        @media (max-width: 600px) {
            .navbar {
                flex-direction: column;
                gap: 15px;
            }

            .nav-links a {
                margin: 0 8px;
            }

            .hero h1 {
                font-size: 32px;
            }
        }
    </style>
</head>

<body>

    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="logo">U-Mentor</div>

        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">

            <h1>Your Smart AI Study Companion</h1>

            <p>
                U-Mentor helps students improve their learning experience
                through study materials, diagnostic quizzes, learning
                analytics and personalised study planning.
            </p>

            <div class="hero-buttons">
                <a href="register.php" class="btn btn-primary">
                    Get Started
                </a>

                <a href="login.php" class="btn btn-secondary">
                    Login
                </a>
            </div>

        </div>
    </section>

    <!-- Features Section -->
    <section class="features">

        <h2>Explore U-Mentor Features</h2>

        <div class="feature-container">

            <div class="feature-card">
                <h3>Learning Materials</h3>
                <p>
                    Upload and manage your study materials
                    in one convenient place.
                </p>
            </div>

            <div class="feature-card">
                <h3>Diagnostic Quiz</h3>
                <p>
                    Test your knowledge and identify
                    areas that need improvement.
                </p>
            </div>

            <div class="feature-card">
                <h3>Learning Analytics</h3>
                <p>
                    Monitor your quiz results and
                    track your learning progress.
                </p>
            </div>

            <div class="feature-card">
                <h3>AI Micro-Tutor</h3>
                <p>
                    Get simple explanations and study
                    guidance for different topics.
                </p>
            </div>

            <div class="feature-card">
                <h3>Study Planner</h3>
                <p>
                    Organise your study tasks and
                    manage your learning schedule.
                </p>
            </div>

        </div>
    </section>

    <!-- Footer -->
    <footer>
        <p>&copy; 2026 U-Mentor. AI Study Companion & Performance Reporter.</p>
    </footer>

</body>
</html>

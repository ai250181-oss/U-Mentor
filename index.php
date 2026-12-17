<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Study Companion & Performance Reporter';
$activePage = 'home';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main id="main-content" tabindex="-1">
    <section class="hero-section">
        <div class="hero-grid">
            <div class="hero-copy">
                <span class="eyebrow">BIC21203 Academic Platform &bull; SDG 9.c Ready</span>
                <h1>U-Mentor: Study Companion &amp; Performance Reporter</h1>
                <p>
                    Transform passive notes into measurable academic improvement. U-Mentor connects your
                    learning materials, diagnostic quizzes, topic-level analytics, and chronotype-aware
                    revision planning in one self-contained university workspace.
                </p>
                <div class="hero-actions">
                    <?php if (isLoggedIn()): ?>
                        <a href="<?php echo currentUserRole() === 'lecturer' ? 'lecturer_dashboard.php' : 'dashboard.php'; ?>" class="btn btn-primary">
                            Go to My Dashboard
                        </a>
                    <?php else: ?>
                        <a href="register.php" class="btn btn-primary">Create Student Account</a>
                        <a href="login.php" class="btn btn-outline">Sign In</a>
                    <?php endif; ?>
                    <a href="about.php" class="btn btn-secondary">Explore How It Works</a>
                </div>
            </div>

            <div class="hero-visual">
                <img src="assets/images/hero-learning.svg"
                     alt="U-Mentor student dashboard preview showing topic mastery bars, quiz trend chart, and revision plan"
                     width="560" height="380">
            </div>
        </div>
    </section>

    <section class="section-block" aria-labelledby="cycle-heading">
        <div class="section-heading">
            <h2 id="cycle-heading">The U-Mentor 6-Stage Learning Cycle</h2>
            <p>Every module shares live database progress so weak topics flow directly into targeted quiz practice and scheduled revision.</p>
        </div>

        <div class="card" style="padding: 16px;">
            <img src="assets/images/learning-cycle.svg"
                 alt="Diagram illustrating the six stages: Study Materials, Diagnostic Quiz, Score Analysis, Weak Topics, Revision Planner, and Mastery Growth"
                 width="720" height="200" style="margin: 0 auto;">
        </div>

        <div class="cycle-steps">
            <article class="cycle-step">
                <span class="cycle-step-num">01</span>
                <h3>Materials</h3>
                <p>Organise lecture PDFs, slides, and notes by topic.</p>
            </article>
            <article class="cycle-step">
                <span class="cycle-step-num">02</span>
                <h3>Diagnostic Quiz</h3>
                <p>Attempt MySQL-backed MCQs with instant marking.</p>
            </article>
            <article class="cycle-step">
                <span class="cycle-step-num">03</span>
                <h3>Analytics</h3>
                <p>Track score history and visual topic accuracy charts.</p>
            </article>
            <article class="cycle-step">
                <span class="cycle-step-num">04</span>
                <h3>Weak Topics</h3>
                <p>Automatically flag sub-60% topics for action.</p>
            </article>
            <article class="cycle-step">
                <span class="cycle-step-num">05</span>
                <h3>Revision Plan</h3>
                <p>Schedule focused tasks matched to your chronotype.</p>
            </article>
            <article class="cycle-step">
                <span class="cycle-step-num">06</span>
                <h3>Mastery Growth</h3>
                <p>Retest weak areas and track improvement over time.</p>
            </article>
        </div>
    </section>

    <section class="section-block" style="padding-top: 10px;" aria-labelledby="benefits-heading">
        <div class="section-heading">
            <h2 id="benefits-heading">Built for Students and University Lecturers</h2>
            <p>Clear role-based workspaces support both independent student mastery and evidence-based class teaching.</p>
        </div>

        <div class="grid-3">
            <article class="card">
                <img src="assets/images/student-analytics.svg"
                     alt="Student topic mastery analytics chart"
                     width="420" height="260" style="border-radius: 10px; margin-bottom: 16px;">
                <h3>Benefits for Students</h3>
                <ul>
                    <li>Personalised dashboard showing average score, weak topics, and upcoming tasks.</li>
                    <li>Attempt review with question-level explanations after every quiz.</li>
                    <li>Early Bird, Standard Day, and Night Owl study planner preferences.</li>
                </ul>
            </article>

            <article class="card">
                <img src="assets/images/revision-planner.svg"
                     alt="Chronotype-aware revision planner schedule illustration"
                     width="420" height="260" style="border-radius: 10px; margin-bottom: 16px;">
                <h3>Chronotype Revision Planner</h3>
                <ul>
                    <li>Turns flagged weak topics into high-priority revision tasks in one click.</li>
                    <li>Supports Early Bird, Standard Day, and Night Owl focus preferences.</li>
                    <li>Fully self-contained in PHP and MySQL with zero external API or third-party dependencies.</li>
                </ul>
            </article>

            <article class="card">
                <img src="assets/images/lecturer-insights.svg"
                     alt="Lecturer class overview and intervention panel"
                     width="420" height="260" style="border-radius: 10px; margin-bottom: 16px;">
                <h3>Benefits for Lecturers</h3>
                <ul>
                    <li>Class performance overview restricted strictly to authorised courses.</li>
                    <li>Topic-level pass rates identifying concepts needing lecture review.</li>
                    <li>Actionable teaching intervention recommendations based on quiz data.</li>
                </ul>
            </article>
        </div>
    </section>

    <section class="section-block" style="padding-top: 0;" aria-labelledby="sdg-heading">
        <div class="card grid-2" style="align-items: center;">
            <div>
                <span class="badge badge-info">SDG 9 &bull; Target 9.c</span>
                <h2 id="sdg-heading" style="margin-top: 10px;">Accessible Learning &amp; Feedback Centre</h2>
                <p>
                    U-Mentor advances United Nations SDG 9 (Target 9.c) by delivering a lightweight,
                    responsive, high-contrast academic platform that works smoothly on campus or low-bandwidth
                    connections, paired with a dedicated Accessibility &amp; Usability Feedback Centre.
                </p>
                <div class="hero-actions">
                    <a href="about.php" class="btn btn-secondary">Read About SDG 9 Integration</a>
                    <a href="contact.php" class="btn btn-outline">Report Usability or Accessibility Issue</a>
                </div>
            </div>
            <div>
                <img src="assets/images/sdg9-accessibility.svg"
                     alt="SDG 9 Target 9.c inclusive and accessible ICT learning illustration"
                     width="420" height="260" style="margin: 0 auto;">
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

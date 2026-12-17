<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'About U-Mentor';
$activePage = 'about';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main id="main-content" class="page-container" tabindex="-1">
    <section class="card card-hero">
        <h1>About U-Mentor</h1>
        <p>U-Mentor is a university learning platform that brings study materials, diagnostic quizzes, performance analytics and revision planning together in one workspace.</p>
    </section>
    <div class="grid-2">
        <section class="card"><h2>Our Purpose</h2><p>U-Mentor helps students organise their learning, identify topics that need further practice and monitor academic progress over time. It also supports lecturers in understanding class performance and planning targeted teaching interventions.</p></section>
        <section class="card"><h2>Who Uses U-Mentor?</h2><p>Students use the platform to manage their learning and revision. Lecturers use their assigned course dashboards to monitor enrolled students and quiz performance.</p></section>
        <section class="card"><h2>For Students</h2><ul><li>Organise and review learning materials.</li><li>Complete diagnostic quizzes and review results.</li><li>Identify strengths and weak topics through analytics.</li><li>Create, edit and track revision tasks.</li></ul></section>
        <section class="card"><h2>For Lecturers</h2><ul><li>View assigned courses and enrolled students.</li><li>Monitor quiz results and topic-level performance.</li><li>Identify topics requiring additional teaching support.</li><li>Use academic evidence to guide interventions.</li></ul></section>
    </div>
    <section class="card"><h2>Monitoring Learning Progress</h2><p>Recorded quiz results and topic accuracy help students evaluate their understanding and prioritise revision. Lecturers can review academic progress within their assigned courses. Students and lecturers can submit questions or feedback through the <a href="contact.php">Contact &amp; Feedback</a> page.</p></section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

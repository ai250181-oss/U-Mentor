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
        <span class="badge badge-info" style="margin-bottom: 10px;">About the Platform &bull; BIC21203</span>
        <h1>About U-Mentor: AI Study Companion &amp; Performance Reporter</h1>
        <p style="margin-bottom: 0; max-width: 820px; opacity: 0.94;">
            U-Mentor is an academic learning companion designed for university courses to connect study materials,
            diagnostic quizzes, real-time analytics, structured AI micro-tutoring, revision planning, and
            lecturer class insights into one unified workflow.
        </p>
    </section>

    <div class="grid-2">
        <section class="card" aria-labelledby="bg-heading">
            <h2 id="bg-heading">Project Background &amp; Problems Addressed</h2>
            <p>
                University students frequently juggle lecture slides across scattered folders, complete practice
                questions without topic-level diagnostics, and struggle to turn exam feedback into structured
                revision schedules. Meanwhile, lecturers often lack timely visibility into which specific
                topics are causing difficulty across a cohort before final assessments.
            </p>
            <ul>
                <li><strong>Fragmented study workflow:</strong> Notes, quizzes, and study schedules normally live in disconnected tools.</li>
                <li><strong>Hidden weak topics:</strong> Overall percentage scores alone rarely reveal which specific sub-topic needs help.</li>
                <li><strong>Generic revision plans:</strong> Fixed schedules ignore individual student chronotypes (Early Bird, Standard Day, Night Owl).</li>
                <li><strong>Delayed teaching intervention:</strong> Lecturers need cohort topic breakdown to adjust tutorials promptly.</li>
            </ul>
        </section>

        <section class="card" aria-labelledby="obj-heading">
            <h2 id="obj-heading">Project Objectives &amp; Intended Users</h2>
            <p><strong>Core Objectives:</strong></p>
            <ul>
                <li>Provide secure role-based workspaces for <strong>university students</strong> and <strong>lecturers</strong>.</li>
                <li>Operate a continuous 7-stage learning cycle backed by a relational MySQL database.</li>
                <li>Deliver transparent 3-step explanations via the AI Micro-Tutor (Root Concept, Misconception Check, Analogy).</li>
                <li>Support inclusive, low-bandwidth access aligned with SDG 9, Target 9.c.</li>
            </ul>
            <p style="margin-bottom: 0;">
                <strong>Intended Users:</strong> Undergraduate and postgraduate students managing coursework mastery,
                and university lecturers monitoring authorised class cohorts.
            </p>
        </section>
    </div>

    <section class="card" aria-labelledby="features-overview-heading">
        <h2 id="features-overview-heading">Main System Features</h2>
        <img src="assets/images/learning-cycle.svg"
             alt="U-Mentor seven-stage learning cycle: Materials, Diagnostic Quiz, Score Analysis, Weak Topics, AI Micro-Tutor, Revision Planner, Mastery Growth"
             width="720" height="200" style="margin: 12px auto 20px;">
        <div class="grid-3">
            <div>
                <h3>1. Learning Materials</h3>
                <p>Upload, tag by course/topic, edit metadata, search, filter, and download study documents safely.</p>
            </div>
            <div>
                <h3>2. Diagnostic Quizzes</h3>
                <p>Database-driven MCQs with automatic grading, weak-topic tagging, and question-by-question attempt review.</p>
            </div>
            <div>
                <h3>3. Learning Analytics</h3>
                <p>Interactive Chart.js trend lines and topic mastery bars computed strictly from real quiz records.</p>
            </div>
            <div>
                <h3>4. AI Micro-Tutor</h3>
                <p>Structured 3-step pedagogical guidance with optional server-side Gemini API and transparent Demo Mode.</p>
            </div>
            <div>
                <h3>5. Revision Planner</h3>
                <p>Full CRUD study scheduler integrating weak-topic priorities and chronotype focus windows.</p>
            </div>
            <div>
                <h3>6. Lecturer Dashboard</h3>
                <p>Authorised class overview, cohort topic breakdown, and data-driven teaching intervention suggestions.</p>
            </div>
        </div>
    </section>

    <section class="card" aria-labelledby="sdg9-detail-heading">
        <div class="grid-2" style="align-items: center;">
            <div>
                <span class="badge badge-info">UN SDG 9 &bull; Target 9.c</span>
                <h2 id="sdg9-detail-heading" style="margin-top: 10px;">Accessible Learning &amp; Feedback Centre</h2>
                <p>
                    United Nations Sustainable Development Goal 9 (Target 9.c) promotes significantly increasing
                    access to information and communications technology and striving for universal, affordable
                    access. U-Mentor puts this into practice across every page:
                </p>
                <ul>
                    <li><strong>Lightweight &amp; fast assets:</strong> Compact semantic HTML5, clean CSS, and optimised inline/SVG illustrations instead of heavy media payloads.</li>
                    <li><strong>High-contrast typography:</strong> Deep navy and white surfaces with clear semantic badges for colour-blind readability.</li>
                    <li><strong>Keyboard navigation:</strong> Skip-to-content link, semantic landmarks, proper form <code>&lt;label&gt;</code> bindings, and visible focus outlines.</li>
                    <li><strong>Accessible multimedia:</strong> Audio study-focus cues paired with WebVTT captions and collapsible text transcripts.</li>
                    <li><strong>Open feedback channel:</strong> Dedicated <a href="contact.php">Contact &amp; Feedback Centre</a> to report accessibility or usability issues directly to the team.</li>
                </ul>
                <p style="font-size: 0.86rem; color: var(--text-600); margin-bottom: 14px;">
                    Note: These measures implement practical accessibility best practices for academic evaluation and do not constitute formal third-party WCAG certification.
                </p>
                <a href="contact.php" class="btn btn-primary">Open Accessibility &amp; Feedback Form</a>
            </div>

            <div>
                <img src="assets/images/sdg9-accessibility.svg"
                     alt="SDG 9 Target 9.c accessible ICT education illustration"
                     width="420" height="260" style="margin: 0 auto 18px;">

                <figure class="media-player-card" style="margin: 0;">
                    <figcaption><strong>Accessible Multimedia Example: Study Focus Audio Cue</strong></figcaption>
                    <audio controls preload="metadata">
                        <source src="assets/media/u-mentor-focus-chime.wav" type="audio/wav">
                        <track kind="captions" src="assets/media/u-mentor-focus-chime.vtt" srclang="en" label="English captions" default>
                        Your browser does not support HTML5 audio playback.
                    </audio>
                    <details>
                        <summary style="cursor: pointer; font-weight: 600; color: var(--navy-900);">Read Full Audio Transcript</summary>
                        <p style="font-size: 0.88rem; margin-top: 8px; margin-bottom: 0;">
                            0:00&ndash;0:01 Soft ascending C4 tone &mdash; Begin study session.
                            0:01&ndash;0:02 E4 tone &mdash; Review materials.
                            0:02&ndash;0:03 G4 tone &mdash; Practise diagnostic recall.
                            0:03&ndash;0:04 C5 tone &mdash; Ready to focus.
                        </p>
                    </details>
                </figure>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

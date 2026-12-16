<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/ai.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireRole('student');

$userId = currentUserId();
$weakTopics = getStudentWeakTopics($conn, $userId);

$prefillTopic = trim($_GET['topic'] ?? '');
$question = '';
$selectedTopic = $prefillTopic;
$tutorResult = null; // ['mode' => 'live'|'demo', 'topic' => ..., 'root_concept' => ..., 'misconception' => ..., 'analogy' => ...]
$notice = '';

if ($prefillTopic !== '' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $question = "Can you explain " . $prefillTopic . " clearly, including common mistakes and an analogy?";
}

/**
 * Call Gemini API securely from the server side when UMENTOR_GEMINI_API_KEY is set.
 */
function callGeminiTutor(string $topic, string $question): ?array
{
    if (UMENTOR_GEMINI_API_KEY === '' || !function_exists('curl_init')) {
        return null;
    }

    $promptText = "You are U-Mentor AI Micro-Tutor helping a university student.\n"
        . "Topic context: " . ($topic !== '' ? $topic : 'General Web/CS') . "\n"
        . "Student question: " . $question . "\n\n"
        . "Respond in valid JSON ONLY with exactly three string keys:\n"
        . "1) \"root_concept\": clear explanation of the foundational concept.\n"
        . "2) \"misconception\": why students commonly get this wrong or misunderstand it.\n"
        . "3) \"analogy\": a practical real-world analogy or short worked example.\n"
        . "Keep each section concise (3-5 sentences), accurate, and academic.";

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
        . rawurlencode(UMENTOR_GEMINI_MODEL)
        . ':generateContent?key=' . rawurlencode(UMENTOR_GEMINI_API_KEY);

    $payload = json_encode([
        'contents' => [
            ['parts' => [['text' => $promptText]]]
        ],
        'generationConfig' => [
            'temperature' => 0.4,
            'responseMimeType' => 'application/json',
        ],
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => 15,
    ]);

    $responseBody = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($responseBody === false || $httpCode < 200 || $httpCode >= 300) {
        return null;
    }

    $decoded = json_decode($responseBody, true);
    $rawText = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
    if ($rawText === '') {
        return null;
    }

    $parsed = json_decode($rawText, true);
    if (!is_array($parsed) || empty($parsed['root_concept'])) {
        return null;
    }

    return [
        'mode'          => 'live',
        'topic'         => $topic !== '' ? $topic : 'AI Explanation',
        'root_concept'  => (string)$parsed['root_concept'],
        'misconception' => (string)($parsed['misconception'] ?? 'Review the question carefully to distinguish related terms.'),
        'analogy'       => (string)($parsed['analogy'] ?? 'Apply the concept step-by-step on a small test case.'),
    ];
}

/**
 * Transparent Demonstration Mode knowledge base (3-part pedagogical structure).
 */
function getDemoTutorResponse(string $input, string $topicLabel): array
{
    $kb = [
        'html' => [
            'keywords' => ['html', 'markup', 'tag', 'semantic'],
            'label'    => 'HTML (HyperText Markup Language)',
            'root'     => 'HTML provides the structural skeleton and semantic meaning of a webpage using elements like <header>, <main>, <article>, <form>, and <a>. Browsers and screen readers rely on semantic HTML tags to understand page hierarchy.',
            'wrong'    => 'A frequent mistake is treating HTML as a visual styling tool (for example using <h1> just to make text big or nesting <div> everywhere instead of semantic landmarks). Styling belongs in CSS, while HTML defines meaning.',
            'analogy'  => 'Think of a house: HTML is the bricks, rooms, and labelled doors (kitchen, bedroom). Without proper room labels, visitors and assistive technologies cannot navigate cleanly.',
        ],
        'css' => [
            'keywords' => ['css', 'style', 'flexbox', 'grid', 'responsive'],
            'label'    => 'CSS (Cascading Style Sheets)',
            'root'     => 'CSS controls visual presentation—colours, typography, spacing (margin/padding), Flexbox/Grid layouts, and responsive media queries—separating design from HTML content.',
            'wrong'    => 'Students often confuse margin (space outside an element border) with padding (space inside an element border), or forget box-sizing: border-box, causing unexpected width overflow on mobile screens.',
            'analogy'  => 'If HTML is the house structure, CSS is the interior paint, furniture arrangement, and lighting—and responsive @media rules are furniture that adapts cleanly to smaller rooms.',
        ],
        'javascript' => [
            'keywords' => ['javascript', ' js ', 'dom', 'event'],
            'label'    => 'JavaScript & DOM Interaction',
            'root'     => 'JavaScript runs in the browser to respond to user events (clicks, form input), update the Document Object Model (DOM) dynamically, and validate data before sending it to the server.',
            'wrong'    => 'A common misconception is relying solely on JavaScript validation for security. Client-side JS improves UX, but attackers can bypass it—so PHP server-side validation is always mandatory.',
            'analogy'  => 'JavaScript is like the electrical switches and sensors inside a building: when you press a button, lights toggle immediately without rebuilding the house.',
        ],
        'php' => [
            'keywords' => ['php', 'session', 'server-side', 'csrf', 'xss', 'password', 'hash', 'access control'],
            'label'    => 'PHP Server-Side Processing & Security',
            'root'     => 'PHP executes on the web server to process POST/GET requests, hash passwords with password_hash(), manage authenticated $_SESSION state with session_regenerate_id(true), verify CSRF tokens, and escape output via htmlspecialchars().',
            'wrong'    => 'Common errors include echoing raw $_POST/$_GET values directly into HTML (creating XSS), forgetting session/role checks on protected pages, or using md5() instead of password_hash().',
            'analogy'  => 'PHP acts like a university registrar behind a secure counter: students submit forms at the window, and the registrar checks ID cards (sessions), verifies stamps (CSRF tokens), and safely updates official records.',
        ],
        'mysql' => [
            'keywords' => ['mysql', 'sql', 'database', 'join', 'key', 'normalis', 'normaliz', 'pdo', 'prepared'],
            'label'    => 'MySQL Relational Databases & SQL Security',
            'root'     => 'MySQL stores structured data across related tables linked by Primary Keys (unique row IDs) and Foreign Keys (referential integrity). Normalisation removes duplicate data, JOINs combine related tables, and PDO prepared statements prevent SQL injection.',
            'wrong'    => 'Two major mistakes are concatenating user input directly into SQL strings ("SELECT * FROM users WHERE email = \'$email\'") instead of using prepared statements (?), and storing repeated multi-value data in one unnormalised table.',
            'analogy'  => 'Think of a library catalogue: instead of rewriting the full author biography on every book card, each book stores an author_id (Foreign Key) pointing to one master Author record (Primary Key).',
        ],
        'study' => [
            'keywords' => ['study', 'revision', 'exam', 'chronotype', 'planner', 'tip'],
            'label'    => 'Evidence-Based Study & Revision Strategy',
            'root'     => 'Active recall (testing yourself with diagnostic quizzes) combined with spaced repetition and chronotype-aligned focus blocks (Early Bird, Standard Day, or Night Owl) produces much stronger retention than passive re-reading.',
            'wrong'    => 'Many students spend hours highlighting notes without testing recall, creating an "illusion of competence" that breaks down during exams.',
            'analogy'  => 'Training for a marathon by only reading running magazines does not build stamina—short, timed practice runs (quizzes) followed by targeted stretching (Micro-Tutor review) build real performance.',
        ],
    ];

    $lower = ' ' . strtolower($input) . ' ';
    foreach ($kb as $entry) {
        foreach ($entry['keywords'] as $kw) {
            if (strpos($lower, $kw) !== false) {
                return [
                    'mode'          => 'demo',
                    'topic'         => $entry['label'],
                    'root_concept'  => $entry['root'],
                    'misconception' => $entry['wrong'],
                    'analogy'       => $entry['analogy'],
                ];
            }
        }
    }

    return [
        'mode'          => 'demo',
        'topic'         => $topicLabel !== '' ? $topicLabel : 'Guided Study Support',
        'root_concept'  => 'In Demonstration Mode, the built-in tutor covers HTML, CSS, JavaScript, PHP Security, MySQL/SQL, Database Keys & Normalisation, and Study Tips. Try selecting one of the topic chips above or asking a specific question such as "Why do we use PDO prepared statements?"',
        'misconception' => 'Avoid memorising syntax without understanding where the code runs (browser vs server vs database) and what problem each layer solves.',
        'analogy'       => 'Break any complex subject into three parts: what it is (definition), what mistake to avoid (debugging), and where you see it in daily life (analogy).',
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $question = trim($_POST['question'] ?? '');
    $selectedTopic = trim($_POST['topic'] ?? '');

    if ($question === '' && $selectedTopic === '') {
        $notice = 'Please enter a question or select a topic chip first.';
    } else {
        $effectiveQuestion = $question !== '' ? $question : ('Explain ' . $selectedTopic . ' clearly.');

        // Attempt live server-side Gemini API if configured, otherwise fallback cleanly to Demo Mode
        $live = callGeminiTutor($selectedTopic, $effectiveQuestion);
        if ($live !== null) {
            $tutorResult = $live;
        } else {
            $tutorResult = getDemoTutorResponse($effectiveQuestion . ' ' . $selectedTopic, $selectedTopic);
        }
    }
}

$liveApiEnabled = (UMENTOR_GEMINI_API_KEY !== '');
$defaultTopics = ['HTML', 'CSS', 'JavaScript', 'PHP', 'MySQL', 'SQL Security', 'Normalisation', 'Study Tips'];

$pageTitle = 'AI Micro-Tutor';
$activePage = 'tutor';
$isAppShell = true;
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="page-header">
    <div>
        <h1>AI Micro-Tutor</h1>
        <p>Targeted 3-step explanations: Root Concept, Common Misconception, and Practical Analogy.</p>
    </div>
    <div>
        <?php if ($liveApiEnabled): ?>
            <span class="badge badge-success">Mode: Live Gemini AI Ready (Server-Side)</span>
        <?php else: ?>
            <span class="badge badge-info">Mode: Demonstration Mode (Predefined Knowledge Base)</span>
        <?php endif; ?>
    </div>
</div>

<?php if ($notice !== ''): ?>
    <div class="alert alert-error" role="alert"><?php echo e($notice); ?></div>
<?php endif; ?>

<?php if (!$liveApiEnabled): ?>
    <div class="alert alert-info">
        <strong>Demonstration Mode Active:</strong> No server-side Gemini API key is currently configured in
        <code>config/ai.php</code>, so responses are served from U-Mentor's structured academic knowledge base and
        explicitly labelled as Demonstration Mode.
    </div>
<?php endif; ?>

<section class="card" aria-labelledby="tutor-ask-heading">
    <h2 id="tutor-ask-heading">Ask Your Micro-Tutor</h2>

    <?php if (!empty($weakTopics)): ?>
        <p style="margin-bottom: 8px;"><strong>Recommended from your quiz weak topics:</strong></p>
        <div class="topic-chips">
            <?php foreach ($weakTopics as $wt): ?>
                <button type="button"
                        class="chip-btn <?php echo strcasecmp($selectedTopic, $wt) === 0 ? 'active' : ''; ?>"
                        onclick="selectTutorTopic('<?php echo e(addslashes($wt)); ?>', this)">
                    Weak Topic: <?php echo e($wt); ?>
                </button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <p style="margin-bottom: 8px;"><strong>Explore core course topics:</strong></p>
    <div class="topic-chips">
        <?php foreach ($defaultTopics as $dt): ?>
            <button type="button"
                    class="chip-btn <?php echo strcasecmp($selectedTopic, $dt) === 0 ? 'active' : ''; ?>"
                    onclick="selectTutorTopic('<?php echo e(addslashes($dt)); ?>', this)">
                <?php echo e($dt); ?>
            </button>
        <?php endforeach; ?>
    </div>

    <form method="POST" action="tutor.php">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
        <input type="hidden" name="topic" id="topic" value="<?php echo e($selectedTopic); ?>">

        <div class="form-group">
            <label for="question">Your Question</label>
            <textarea id="question" name="question" rows="4"
                      placeholder="Example: Why should we use PDO prepared statements instead of concatenating SQL?"><?php echo e($question); ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Get 3-Step Explanation</button>
    </form>

    <?php if ($tutorResult !== null): ?>
        <div class="tutor-structured" aria-live="polite">
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; padding-top: 12px; border-top: 1px solid var(--border);">
                <h3 style="margin: 0;">Topic: <?php echo e($tutorResult['topic']); ?></h3>
                <?php if ($tutorResult['mode'] === 'live'): ?>
                    <span class="badge badge-success">Source: Live Gemini AI (Server-Side)</span>
                <?php else: ?>
                    <span class="badge badge-warn">Source: Demonstration Mode (Predefined Explanation)</span>
                <?php endif; ?>
            </div>

            <div class="tutor-block">
                <h3>1. Root Concept</h3>
                <p><?php echo e($tutorResult['root_concept']); ?></p>
            </div>

            <div class="tutor-block" style="border-left-color: var(--warn-tx); background: var(--warn-bg);">
                <h3>2. Why Misconceptions or Wrong Answers Happen</h3>
                <p><?php echo e($tutorResult['misconception']); ?></p>
            </div>

            <div class="tutor-block" style="border-left-color: var(--success-tx); background: var(--success-bg);">
                <h3>3. Practical Analogy &amp; Example</h3>
                <p><?php echo e($tutorResult['analogy']); ?></p>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 6px;">
                <a href="planner.php?topic=<?php echo urlencode($selectedTopic !== '' ? $selectedTopic : $tutorResult['topic']); ?>" class="btn btn-primary btn-sm">
                    Schedule Revision for This Topic
                </a>
                <a href="quiz.php" class="btn btn-outline btn-sm">Retest Yourself in Diagnostic Quiz</a>
            </div>
        </div>
    <?php endif; ?>
</section>

<section class="grid-3" aria-label="Micro-tutor learning principles">
    <article class="card">
        <h3>Root Concept First</h3>
        <p style="margin: 0;">Understand the core principle before memorising syntax or exam shortcuts.</p>
    </article>
    <article class="card">
        <h3>Error Diagnosis</h3>
        <p style="margin: 0;">See exactly why common wrong options look tempting and how to rule them out.</p>
    </article>
    <article class="card">
        <h3>Connect to Revision</h3>
        <p style="margin: 0;">Turn any explanation into a scheduled revision block in one click.</p>
    </article>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

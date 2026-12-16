<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireRole('student');

$userId = currentUserId();
$message = '';
$messageType = '';

// Fetch user's saved chronotype
$uStmt = $conn->prepare("SELECT chronotype FROM users WHERE user_id = ? LIMIT 1");
$uStmt->execute([$userId]);
$userRow = $uStmt->fetch();
$defaultChronotype = $userRow['chronotype'] ?? 'Standard Day';

// Weak topics from diagnostic quizzes
$weakTopics = getStudentWeakTopics($conn, $userId);
$prefillTopic = trim($_GET['topic'] ?? '');
$prefillTitle = $prefillTopic !== '' ? ('Revise ' . $prefillTopic) : '';
$prefillPriority = ($prefillTopic !== '' && in_array($prefillTopic, $weakTopics, true)) ? 'High' : 'Normal';

$validChronotypes = ['Early Bird', 'Standard Day', 'Night Owl'];
$validStatuses = ['Pending', 'Completed'];
$validPriorities = ['Normal', 'High'];

// CREATE: Add study plan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_plan'])) {
    verifyCsrfToken();

    $title = trim($_POST['title'] ?? '');
    $topic = trim($_POST['topic'] ?? 'General');
    $studyDate = trim($_POST['study_date'] ?? '');
    $startTime = trim($_POST['start_time'] ?? '');
    $duration = max(10, min(360, (int)($_POST['duration_minutes'] ?? 45)));
    $chronotype = $_POST['chronotype'] ?? $defaultChronotype;
    $priority = $_POST['priority'] ?? 'Normal';
    $notes = trim($_POST['notes'] ?? '');

    if ($topic === '') $topic = 'General';
    if (!in_array($chronotype, $validChronotypes, true)) $chronotype = 'Standard Day';
    if (!in_array($priority, $validPriorities, true)) $priority = 'Normal';

    if ($title === '' || $studyDate === '') {
        $message = 'Please provide a study task title and study date.';
        $messageType = 'error';
    } else {
        $timeValue = $startTime !== '' ? $startTime : null;
        $stmt = $conn->prepare("
            INSERT INTO study_plans
                (user_id, title, topic, study_date, start_time, duration_minutes, chronotype, priority, status, notes, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?, NOW())
        ");
        $stmt->execute([$userId, $title, $topic, $studyDate, $timeValue, $duration, $chronotype, $priority, $notes]);

        $message = 'Study session added to your revision planner!';
        $messageType = 'success';
        $prefillTopic = '';
        $prefillTitle = '';
    }
}

// UPDATE: Edit study plan details (ownership verified)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_plan'])) {
    verifyCsrfToken();

    $planId = (int)($_POST['plan_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $topic = trim($_POST['topic'] ?? 'General');
    $studyDate = trim($_POST['study_date'] ?? '');
    $startTime = trim($_POST['start_time'] ?? '');
    $duration = max(10, min(360, (int)($_POST['duration_minutes'] ?? 45)));
    $chronotype = $_POST['chronotype'] ?? 'Standard Day';
    $priority = $_POST['priority'] ?? 'Normal';
    $status = $_POST['status'] ?? 'Pending';
    $notes = trim($_POST['notes'] ?? '');

    if ($topic === '') $topic = 'General';
    if (!in_array($chronotype, $validChronotypes, true)) $chronotype = 'Standard Day';
    if (!in_array($priority, $validPriorities, true)) $priority = 'Normal';
    if (!in_array($status, $validStatuses, true)) $status = 'Pending';

    if ($title === '' || $studyDate === '') {
        $message = 'Task title and study date are required.';
        $messageType = 'error';
    } else {
        $timeValue = $startTime !== '' ? $startTime : null;
        $stmt = $conn->prepare("
            UPDATE study_plans
            SET title = ?, topic = ?, study_date = ?, start_time = ?, duration_minutes = ?,
                chronotype = ?, priority = ?, status = ?, notes = ?
            WHERE plan_id = ? AND user_id = ?
        ");
        $stmt->execute([$title, $topic, $studyDate, $timeValue, $duration, $chronotype, $priority, $status, $notes, $planId, $userId]);

        $message = 'Study task updated successfully!';
        $messageType = 'success';
    }
}

// UPDATE: Quick status toggle (ownership verified)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    verifyCsrfToken();

    $planId = (int)($_POST['plan_id'] ?? 0);
    $status = $_POST['status'] ?? 'Pending';

    if (in_array($status, $validStatuses, true)) {
        $stmt = $conn->prepare("UPDATE study_plans SET status = ? WHERE plan_id = ? AND user_id = ?");
        $stmt->execute([$status, $planId, $userId]);
        $message = 'Study task status updated!';
        $messageType = 'success';
    }
}

// DELETE: Delete study plan (ownership verified)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_plan'])) {
    verifyCsrfToken();

    $planId = (int)($_POST['plan_id'] ?? 0);
    $stmt = $conn->prepare("DELETE FROM study_plans WHERE plan_id = ? AND user_id = ?");
    $stmt->execute([$planId, $userId]);

    $message = 'Study task deleted.';
    $messageType = 'success';
}

// READ: Fetch student's study plans
$stmt = $conn->prepare("
    SELECT *
    FROM study_plans
    WHERE user_id = ?
    ORDER BY FIELD(status, 'Pending', 'Completed'), study_date ASC, start_time ASC
");
$stmt->execute([$userId]);
$plans = $stmt->fetchAll();

$upcomingPlans = [];
$completedPlansList = [];
foreach ($plans as $p) {
    if ($p['status'] === 'Completed') {
        $completedPlansList[] = $p;
    } else {
        $upcomingPlans[] = $p;
    }
}

$pageTitle = 'Revision Planner';
$activePage = 'planner';
$isAppShell = true;
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="page-header">
    <div>
        <h1>Revision Planner</h1>
        <p>Schedule focused revision sessions matched to your chronotype and weak quiz topics.</p>
    </div>
    <a href="analytics.php" class="btn btn-secondary">Back to Analytics</a>
</div>

<?php if ($message !== ''): ?>
    <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'error'; ?>" role="alert">
        <?php echo e($message); ?>
    </div>
<?php endif; ?>

<section class="grid-3" aria-label="Study plan summary" style="margin-bottom: 22px;">
    <article class="stat-card">
        <span class="stat-label">Total Revision Tasks</span>
        <div class="stat-value"><?php echo count($plans); ?></div>
    </article>
    <article class="stat-card">
        <span class="stat-label">Upcoming / Pending</span>
        <div class="stat-value"><?php echo count($upcomingPlans); ?></div>
    </article>
    <article class="stat-card">
        <span class="stat-label">Completed Tasks</span>
        <div class="stat-value"><?php echo count($completedPlansList); ?></div>
    </article>
</section>

<?php if (!empty($weakTopics)): ?>
    <section class="card" aria-labelledby="weak-priority-heading">
        <h2 id="weak-priority-heading">Revision Priorities From Your Diagnostic Quizzes</h2>
        <p>Click a flagged weak topic below to pre-fill a High Priority revision task:</p>
        <div style="display: flex; flex-wrap: wrap; gap: 10px;">
            <?php foreach ($weakTopics as $wt): ?>
                <a href="planner.php?topic=<?php echo urlencode($wt); ?>" class="btn btn-outline btn-sm">
                    + Schedule "<?php echo e($wt); ?>"
                </a>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<div class="grid-2" style="align-items: start;">
    <section class="card" aria-labelledby="add-task-heading">
        <h2 id="add-task-heading">Add Study Task</h2>
        <form method="POST" action="planner.php">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">

            <div class="form-group">
                <label for="plan_title">Task Title</label>
                <input type="text" id="plan_title" name="title"
                       value="<?php echo e($prefillTitle); ?>"
                       placeholder="e.g. Practise MySQL Foreign Keys & Joins" maxlength="150" required>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="plan_topic">Study Topic</label>
                    <input type="text" id="plan_topic" name="topic"
                           value="<?php echo e($prefillTopic !== '' ? $prefillTopic : 'Web Development'); ?>"
                           maxlength="100" required>
                </div>

                <div class="form-group">
                    <label for="plan_priority">Priority</label>
                    <select id="plan_priority" name="priority">
                        <option value="Normal" <?php echo $prefillPriority === 'Normal' ? 'selected' : ''; ?>>Normal</option>
                        <option value="High" <?php echo $prefillPriority === 'High' ? 'selected' : ''; ?>>High (Weak Topic Priority)</option>
                    </select>
                </div>
            </div>

            <div class="grid-3">
                <div class="form-group">
                    <label for="study_date">Study Date</label>
                    <input type="date" id="study_date" name="study_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="start_time">Start Time</label>
                    <input type="time" id="start_time" name="start_time" value="09:00">
                </div>

                <div class="form-group">
                    <label for="duration_minutes">Duration (mins)</label>
                    <input type="number" id="duration_minutes" name="duration_minutes" min="10" max="360" value="45" required>
                </div>
            </div>

            <div class="form-group">
                <label for="chronotype">Study Chronotype Preference</label>
                <select id="chronotype" name="chronotype">
                    <?php foreach ($validChronotypes as $ct): ?>
                        <option value="<?php echo e($ct); ?>" <?php echo $defaultChronotype === $ct ? 'selected' : ''; ?>>
                            <?php echo e($ct); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="form-hint"><?php echo e(getChronotypeRecommendation($defaultChronotype)); ?></p>
            </div>

            <div class="form-group">
                <label for="notes">Revision Notes (Optional)</label>
                <textarea id="notes" name="notes" rows="2" placeholder="Chapters, exercises, or Micro-Tutor questions to review"></textarea>
            </div>

            <button type="submit" name="add_plan" class="btn btn-primary" style="width: 100%;">Add Study Task</button>
        </form>
    </section>

    <section class="card" aria-labelledby="focus-cue-heading">
        <h2 id="focus-cue-heading">Chronotype &amp; Accessible Focus Cue</h2>
        <p>
            Your account chronotype is set to <strong><?php echo e($defaultChronotype); ?></strong>.
            Match demanding weak-topic sessions to your highest-energy hours:
        </p>
        <ul>
            <li><strong>Early Bird:</strong> 06:30 &ndash; 10:30 for problem-solving and diagnostic quizzes.</li>
            <li><strong>Standard Day:</strong> 09:00 &ndash; 17:00 structured 45-minute study blocks.</li>
            <li><strong>Night Owl:</strong> 19:30 &ndash; 23:30 quiet evening deep-work blocks.</li>
        </ul>

        <figure class="media-player-card" style="margin: 16px 0 0;">
            <figcaption><strong>Study Session Focus Chime (Accessible Audio Cue)</strong></figcaption>
            <audio controls preload="metadata">
                <source src="assets/media/u-mentor-focus-chime.wav" type="audio/wav">
                <track kind="captions" src="assets/media/u-mentor-focus-chime.vtt" srclang="en" label="English cues" default>
                Your browser does not support HTML5 audio playback.
            </audio>
            <details>
                <summary style="cursor: pointer; font-weight: 600; color: var(--navy-900);">View Audio Cue Transcript</summary>
                <p style="font-size: 0.88rem; margin-top: 8px; margin-bottom: 0;">
                    Four-second ascending C-major harmonic chime (C4 &rarr; E4 &rarr; G4 &rarr; C5) signalling the start of a focused revision session.
                </p>
            </details>
        </figure>
    </section>
</div>

<section class="card" aria-labelledby="upcoming-heading">
    <h2 id="upcoming-heading">Upcoming Study Tasks (<?php echo count($upcomingPlans); ?>)</h2>
    <?php if (!empty($upcomingPlans)): ?>
        <div style="display: flex; flex-direction: column; gap: 14px;">
            <?php foreach ($upcomingPlans as $plan): ?>
                <?php $editId = 'edit-plan-' . (int)$plan['plan_id']; ?>
                <article style="border: 1px solid var(--border); border-radius: 10px; padding: 18px;">
                    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 10px;">
                        <div>
                            <h3 style="margin-bottom: 6px;"><?php echo e($plan['title']); ?></h3>
                            <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px;">
                                <span class="badge badge-info"><?php echo e($plan['topic']); ?></span>
                                <span class="badge <?php echo $plan['priority'] === 'High' ? 'badge-danger' : 'badge-warn'; ?>">
                                    <?php echo e($plan['priority']); ?> Priority
                                </span>
                                <span class="badge badge-info"><?php echo e($plan['chronotype']); ?></span>
                            </div>
                        </div>
                        <div style="font-size: 0.9rem; color: var(--text-700);">
                            <strong><?php echo e($plan['study_date']); ?></strong>
                            <?php if (!empty($plan['start_time'])): ?>
                                at <?php echo e(substr($plan['start_time'], 0, 5)); ?>
                            <?php endif; ?>
                            &bull; <?php echo (int)$plan['duration_minutes']; ?> mins
                        </div>
                    </div>

                    <?php if (!empty($plan['notes'])): ?>
                        <p style="margin-bottom: 12px; font-size: 0.92rem;"><?php echo e($plan['notes']); ?></p>
                    <?php endif; ?>

                    <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                        <form method="POST" action="planner.php" style="margin: 0;">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                            <input type="hidden" name="plan_id" value="<?php echo (int)$plan['plan_id']; ?>">
                            <input type="hidden" name="status" value="Completed">
                            <button type="submit" name="update_status" class="btn btn-primary btn-sm">Mark Completed</button>
                        </form>

                        <button type="button" class="btn btn-outline btn-sm" onclick="toggleEditPanel('<?php echo $editId; ?>')">
                            Edit Task
                        </button>

                        <a href="tutor.php?topic=<?php echo urlencode($plan['topic']); ?>" class="btn btn-secondary btn-sm">
                            Micro-Tutor Help
                        </a>

                        <form method="POST" action="planner.php" style="margin: 0;"
                              onsubmit="return confirm('Delete this study task?');">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                            <input type="hidden" name="plan_id" value="<?php echo (int)$plan['plan_id']; ?>">
                            <button type="submit" name="delete_plan" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </div>

                    <div id="<?php echo $editId; ?>" hidden style="margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--border);">
                        <form method="POST" action="planner.php">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                            <input type="hidden" name="plan_id" value="<?php echo (int)$plan['plan_id']; ?>">

                            <div class="grid-3">
                                <div class="form-group">
                                    <label for="et_<?php echo (int)$plan['plan_id']; ?>">Title</label>
                                    <input type="text" id="et_<?php echo (int)$plan['plan_id']; ?>" name="title" value="<?php echo e($plan['title']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="etp_<?php echo (int)$plan['plan_id']; ?>">Topic</label>
                                    <input type="text" id="etp_<?php echo (int)$plan['plan_id']; ?>" name="topic" value="<?php echo e($plan['topic']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="epr_<?php echo (int)$plan['plan_id']; ?>">Priority</label>
                                    <select id="epr_<?php echo (int)$plan['plan_id']; ?>" name="priority">
                                        <option value="Normal" <?php echo $plan['priority'] === 'Normal' ? 'selected' : ''; ?>>Normal</option>
                                        <option value="High" <?php echo $plan['priority'] === 'High' ? 'selected' : ''; ?>>High</option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid-4">
                                <div class="form-group">
                                    <label for="ed_<?php echo (int)$plan['plan_id']; ?>">Date</label>
                                    <input type="date" id="ed_<?php echo (int)$plan['plan_id']; ?>" name="study_date" value="<?php echo e($plan['study_date']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="est_<?php echo (int)$plan['plan_id']; ?>">Start Time</label>
                                    <input type="time" id="est_<?php echo (int)$plan['plan_id']; ?>" name="start_time" value="<?php echo e($plan['start_time'] ? substr($plan['start_time'], 0, 5) : ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="edur_<?php echo (int)$plan['plan_id']; ?>">Duration (mins)</label>
                                    <input type="number" id="edur_<?php echo (int)$plan['plan_id']; ?>" name="duration_minutes" min="10" max="360" value="<?php echo (int)$plan['duration_minutes']; ?>">
                                </div>
                                <div class="form-group">
                                    <label for="ect_<?php echo (int)$plan['plan_id']; ?>">Chronotype</label>
                                    <select id="ect_<?php echo (int)$plan['plan_id']; ?>" name="chronotype">
                                        <?php foreach ($validChronotypes as $ct): ?>
                                            <option value="<?php echo e($ct); ?>" <?php echo $plan['chronotype'] === $ct ? 'selected' : ''; ?>>
                                                <?php echo e($ct); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <input type="hidden" name="status" value="<?php echo e($plan['status']); ?>">
                            <div class="form-group">
                                <label for="en_<?php echo (int)$plan['plan_id']; ?>">Notes</label>
                                <textarea id="en_<?php echo (int)$plan['plan_id']; ?>" name="notes" rows="2"><?php echo e($plan['notes']); ?></textarea>
                            </div>
                            <div style="display: flex; gap: 10px;">
                                <button type="submit" name="edit_plan" class="btn btn-primary btn-sm">Save Task</button>
                                <button type="button" class="btn btn-outline btn-sm" onclick="toggleEditPanel('<?php echo $editId; ?>')">Cancel</button>
                            </div>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>No pending study tasks! Add a revision session above to stay on track.</p>
        </div>
    <?php endif; ?>
</section>

<section class="card" aria-labelledby="completed-heading">
    <h2 id="completed-heading">Completed Study Tasks (<?php echo count($completedPlansList); ?>)</h2>
    <?php if (!empty($completedPlansList)): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Task</th>
                        <th>Topic</th>
                        <th>Date &amp; Duration</th>
                        <th>Chronotype</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($completedPlansList as $cp): ?>
                        <tr>
                            <td><strong><?php echo e($cp['title']); ?></strong></td>
                            <td><span class="badge badge-success"><?php echo e($cp['topic']); ?></span></td>
                            <td><?php echo e($cp['study_date']); ?> (<?php echo (int)$cp['duration_minutes']; ?> mins)</td>
                            <td><?php echo e($cp['chronotype']); ?></td>
                            <td>
                                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                    <form method="POST" action="planner.php" style="margin: 0;">
                                        <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                                        <input type="hidden" name="plan_id" value="<?php echo (int)$cp['plan_id']; ?>">
                                        <input type="hidden" name="status" value="Pending">
                                        <button type="submit" name="update_status" class="btn btn-outline btn-sm">Reopen</button>
                                    </form>
                                    <form method="POST" action="planner.php" style="margin: 0;"
                                          onsubmit="return confirm('Delete this completed task?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                                        <input type="hidden" name="plan_id" value="<?php echo (int)$cp['plan_id']; ?>">
                                        <button type="submit" name="delete_plan" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>Completed revision tasks will appear here once you mark them done.</p>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

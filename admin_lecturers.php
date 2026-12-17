<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Strict administrator-only protection (students and lecturers cannot access this page)
requireRole('admin');

$message = '';
$messageType = '';
$fullName = '';
$email = '';

// Create Lecturer Account (Administrator-only action)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_lecturer'])) {
    verifyCsrfToken();

    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $assignCourseId = !empty($_POST['assign_course_id']) ? (int)$_POST['assign_course_id'] : 0;

    if ($fullName === '' || mb_strlen($fullName) < 2) {
        $message = 'Please enter the lecturer full name (at least 2 characters).';
        $messageType = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid institutional email address.';
        $messageType = 'error';
    } elseif (strlen($password) < 8) {
        $message = 'Password must be at least 8 characters long.';
        $messageType = 'error';
    } elseif ($password !== $confirmPassword) {
        $message = 'Password and Confirm Password do not match.';
        $messageType = 'error';
    } else {
        $checkStmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
        $checkStmt->execute([$email]);

        if ($checkStmt->fetch()) {
            $message = 'An account with this email address already exists.';
            $messageType = 'error';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            $conn->beginTransaction();
            try {
                // Strictly set role = 'lecturer' (never 'admin')
                $insStmt = $conn->prepare("
                    INSERT INTO users (full_name, email, password, role)
                    VALUES (?, ?, ?, 'lecturer')
                ");
                $insStmt->execute([$fullName, $email, $hashed]);
                $newLecturerId = (int)$conn->lastInsertId();

                if ($assignCourseId > 0) {
                    $updCourse = $conn->prepare("UPDATE courses SET lecturer_id = ? WHERE course_id = ?");
                    $updCourse->execute([$newLecturerId, $assignCourseId]);
                }

                $conn->commit();
                $message = 'Lecturer account created successfully for ' . $fullName . '.';
                $messageType = 'success';
                $fullName = '';
                $email = '';
            } catch (Throwable $ex) {
                $conn->rollBack();
                error_log("Create lecturer error: " . $ex->getMessage());
                $message = 'Unable to create lecturer account. Please try again.';
                $messageType = 'error';
            }
        }
    }
}

// Reassign Course to Lecturer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_course'])) {
    verifyCsrfToken();

    $courseId = (int)($_POST['course_id'] ?? 0);
    $lecturerId = (int)($_POST['lecturer_id'] ?? 0);

    $checkLec = $conn->prepare("SELECT user_id FROM users WHERE user_id = ? AND role = 'lecturer' LIMIT 1");
    $checkLec->execute([$lecturerId]);

    if ($courseId > 0 && $checkLec->fetch()) {
        $upd = $conn->prepare("UPDATE courses SET lecturer_id = ? WHERE course_id = ?");
        $upd->execute([$lecturerId, $courseId]);
        $message = 'Course assignment updated.';
        $messageType = 'success';
    } else {
        $message = 'Invalid course or lecturer selected.';
        $messageType = 'error';
    }
}

// Fetch existing lecturers and their assigned courses
$lecturersStmt = $conn->query("
    SELECT u.user_id, u.full_name, u.email, u.created_at,
           GROUP_CONCAT(DISTINCT c.course_code ORDER BY c.course_code SEPARATOR ', ') AS assigned_courses
    FROM users u
    LEFT JOIN courses c ON c.lecturer_id = u.user_id
    WHERE u.role = 'lecturer'
    GROUP BY u.user_id, u.full_name, u.email, u.created_at
    ORDER BY u.full_name ASC
");
$lecturers = $lecturersStmt->fetchAll();

$coursesStmt = $conn->query("
    SELECT c.course_id, c.course_code, c.course_name, u.full_name AS lecturer_name, c.lecturer_id
    FROM courses c
    INNER JOIN users u ON c.lecturer_id = u.user_id
    ORDER BY c.course_code ASC
");
$courses = $coursesStmt->fetchAll();

$pageTitle = 'Administrator — Manage Lecturers';
$activePage = 'admin_lecturers';
$isAppShell = true;
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="page-header">
    <div>
        <h1>Administrator: Lecturer Account Management</h1>
        <p>Create verified lecturer accounts and manage course assignments.</p>
    </div>
</div>

<?php if ($message !== ''): ?>
    <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'error'; ?>" role="alert">
        <?php echo e($message); ?>
    </div>
<?php endif; ?>

<div class="grid-2" style="align-items: start;">
    <section class="card" aria-labelledby="create-lecturer-heading">
        <h2 id="create-lecturer-heading">Create New Lecturer Account</h2>
        <form method="POST" action="admin_lecturers.php">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">

            <div class="form-group">
                <label for="lec_name">Full Name</label>
                <input type="text" id="lec_name" name="full_name" value="<?php echo e($fullName); ?>"
                       placeholder="e.g. Dr. Amirul Hakim" maxlength="100" required>
            </div>

            <div class="form-group">
                <label for="lec_email">Institutional Email</label>
                <input type="email" id="lec_email" name="email" value="<?php echo e($email); ?>"
                       placeholder="lecturer@university.edu.my" maxlength="150" required>
            </div>

            <div class="form-group">
                <label for="lec_pass">Temporary Password</label>
                <input type="password" id="lec_pass" name="password" minlength="8"
                       placeholder="Minimum 8 characters" required>
            </div>

            <div class="form-group">
                <label for="lec_pass2">Confirm Password</label>
                <input type="password" id="lec_pass2" name="confirm_password" minlength="8"
                       placeholder="Re-enter password" required>
            </div>

            <div class="form-group">
                <label for="assign_course_id">Assign Existing Course (Optional)</label>
                <select id="assign_course_id" name="assign_course_id">
                    <option value="0">Do not reassign any course now</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?php echo (int)$c['course_id']; ?>">
                            <?php echo e($c['course_code'] . ' — ' . $c['course_name'] . ' (Current: ' . $c['lecturer_name'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" name="create_lecturer" class="btn btn-primary" style="width: 100%;">
                Create Lecturer Account
            </button>
        </form>
    </section>

    <section class="card" aria-labelledby="assign-course-heading">
        <h2 id="assign-course-heading">Course-to-Lecturer Assignment</h2>
        <p>Assign an existing course to a lecturer to control which class cohorts they are authorised to monitor.</p>
        <form method="POST" action="admin_lecturers.php">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">

            <div class="form-group">
                <label for="course_id">Course</label>
                <select id="course_id" name="course_id" required>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?php echo (int)$c['course_id']; ?>">
                            <?php echo e($c['course_code'] . ' — ' . $c['course_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="lecturer_id">Assigned Lecturer</label>
                <select id="lecturer_id" name="lecturer_id" required>
                    <?php foreach ($lecturers as $lec): ?>
                        <option value="<?php echo (int)$lec['user_id']; ?>">
                            <?php echo e($lec['full_name'] . ' (' . $lec['email'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" name="assign_course" class="btn btn-secondary" style="width: 100%;">
                Update Course Assignment
            </button>
        </form>
    </section>
</div>

<section class="card" aria-labelledby="lecturer-list-heading">
    <h2 id="lecturer-list-heading">Registered Lecturer Accounts (<?php echo count($lecturers); ?>)</h2>
    <?php if (!empty($lecturers)): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Assigned Courses</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lecturers as $lec): ?>
                        <tr>
                            <td><strong><?php echo e($lec['full_name']); ?></strong></td>
                            <td><?php echo e($lec['email']); ?></td>
                            <td><span class="role-badge role-lecturer">Lecturer</span></td>
                            <td><?php echo !empty($lec['assigned_courses']) ? e($lec['assigned_courses']) : '—'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>No lecturer accounts exist yet.</p>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

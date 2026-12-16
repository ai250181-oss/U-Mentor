<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireRole('student');

$userId = currentUserId();
$message = '';
$messageType = '';

// Fetch courses the student is enrolled in for optional tagging
$courseStmt = $conn->prepare("
    SELECT c.course_id, c.course_code, c.course_name
    FROM course_enrollments ce
    INNER JOIN courses c ON ce.course_id = c.course_id
    WHERE ce.student_id = ?
    ORDER BY c.course_code ASC
");
$courseStmt->execute([$userId]);
$courses = $courseStmt->fetchAll();

// CREATE: Upload material
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_material'])) {
    verifyCsrfToken();

    $title = trim($_POST['title'] ?? '');
    $topic = trim($_POST['topic'] ?? 'General');
    $description = trim($_POST['description'] ?? '');
    $courseId = !empty($_POST['course_id']) ? (int)$_POST['course_id'] : null;

    if ($topic === '') {
        $topic = 'General';
    }

    $allowedExtensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx'];
    $allowedMimeTypes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/zip',
        'application/octet-stream', // fallback for some Office zips on Windows
    ];
    $maxSize = 5 * 1024 * 1024;

    if ($title === '') {
        $message = 'Please enter a material title.';
        $messageType = 'error';
    } elseif (!isset($_FILES['material_file']) || $_FILES['material_file']['error'] !== UPLOAD_ERR_OK) {
        $message = 'Please select a valid file to upload.';
        $messageType = 'error';
    } else {
        $originalName = $_FILES['material_file']['name'];
        $fileSize = (int)$_FILES['material_file']['size'];
        $tmpName = $_FILES['material_file']['tmp_name'];
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        $detectedMime = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detectedMime = (string)finfo_file($finfo, $tmpName);
                finfo_close($finfo);
            }
        }

        if (!in_array($extension, $allowedExtensions, true)) {
            $message = 'Only PDF, DOC, DOCX, PPT, and PPTX files are allowed.';
            $messageType = 'error';
        } elseif ($detectedMime !== '' && !in_array($detectedMime, $allowedMimeTypes, true)) {
            $message = 'The uploaded file content does not match an allowed document format.';
            $messageType = 'error';
        } elseif ($fileSize <= 0 || $fileSize > $maxSize) {
            $message = 'File size must be greater than 0 bytes and not exceed 5 MB.';
            $messageType = 'error';
        } else {
            $uploadDir = __DIR__ . '/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $newFileName = uniqid('material_', true) . '.' . $extension;
            $filePath = $uploadDir . $newFileName;

            if (move_uploaded_file($tmpName, $filePath)) {
                $stmt = $conn->prepare("
                    INSERT INTO learning_materials
                        (user_id, course_id, title, topic, description, file_name, file_size, file_type, uploaded_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $userId,
                    $courseId,
                    $title,
                    $topic,
                    $description,
                    $newFileName,
                    $fileSize,
                    strtoupper($extension),
                ]);

                $message = 'Learning material uploaded successfully!';
                $messageType = 'success';
            } else {
                $message = 'Unable to store uploaded file. Please try again.';
                $messageType = 'error';
            }
        }
    }
}

// UPDATE: Edit material metadata (ownership verified)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_material'])) {
    verifyCsrfToken();

    $materialId = (int)($_POST['material_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $topic = trim($_POST['topic'] ?? 'General');
    $description = trim($_POST['description'] ?? '');
    $courseId = !empty($_POST['course_id']) ? (int)$_POST['course_id'] : null;

    if ($topic === '') {
        $topic = 'General';
    }

    if ($title === '') {
        $message = 'Material title cannot be empty.';
        $messageType = 'error';
    } else {
        $stmt = $conn->prepare("
            UPDATE learning_materials
            SET title = ?, topic = ?, description = ?, course_id = ?
            WHERE material_id = ? AND user_id = ?
        ");
        $stmt->execute([$title, $topic, $description, $courseId, $materialId, $userId]);

        if ($stmt->rowCount() > 0) {
            $message = 'Material details updated successfully.';
            $messageType = 'success';
        } else {
            $message = 'No changes saved or material not found.';
            $messageType = 'info';
        }
    }
}

// DELETE: Delete material (ownership verified)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_material'])) {
    verifyCsrfToken();

    $materialId = (int)($_POST['material_id'] ?? 0);

    $stmt = $conn->prepare("SELECT file_name FROM learning_materials WHERE material_id = ? AND user_id = ?");
    $stmt->execute([$materialId, $userId]);
    $material = $stmt->fetch();

    if ($material) {
        $delStmt = $conn->prepare("DELETE FROM learning_materials WHERE material_id = ? AND user_id = ?");
        $delStmt->execute([$materialId, $userId]);

        $filePath = __DIR__ . '/uploads/' . basename($material['file_name']);
        if (is_file($filePath)) {
            unlink($filePath);
        }

        $message = 'Material deleted successfully.';
        $messageType = 'success';
    } else {
        $message = 'Material not found or permission denied.';
        $messageType = 'error';
    }
}

// Search & Filter (READ)
$searchQuery = trim($_GET['q'] ?? '');
$filterCourse = !empty($_GET['course']) ? (int)$_GET['course'] : 0;

$sql = "
    SELECT lm.*, c.course_code, c.course_name
    FROM learning_materials lm
    LEFT JOIN courses c ON lm.course_id = c.course_id
    WHERE lm.user_id = ?
";
$params = [$userId];

if ($searchQuery !== '') {
    $sql .= " AND (lm.title LIKE ? OR lm.description LIKE ? OR lm.topic LIKE ?)";
    $like = '%' . $searchQuery . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($filterCourse > 0) {
    $sql .= " AND lm.course_id = ?";
    $params[] = $filterCourse;
}

$sql .= " ORDER BY lm.uploaded_at DESC";
$listStmt = $conn->prepare($sql);
$listStmt->execute($params);
$materials = $listStmt->fetchAll();

$pageTitle = 'Learning Materials';
$activePage = 'materials';
$isAppShell = true;
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="page-header">
    <div>
        <h1>Learning Materials</h1>
        <p>Upload, tag, edit, search, and download your personal university study files.</p>
    </div>
    <a href="quiz.php" class="btn btn-secondary">Next: Diagnostic Quiz &rarr;</a>
</div>

<?php if ($message !== ''): ?>
    <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : ($messageType === 'info' ? 'info' : 'error'); ?>" role="alert">
        <?php echo e($message); ?>
    </div>
<?php endif; ?>

<div class="grid-2" style="align-items: start;">
    <section class="card" aria-labelledby="upload-heading">
        <h2 id="upload-heading">Upload New Material</h2>
        <form method="POST" action="materials.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">

            <div class="form-group">
                <label for="upload_title">Material Title</label>
                <input type="text" id="upload_title" name="title" placeholder="e.g. Week 4 - PHP PDO & Prepared Statements" maxlength="150" required>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="upload_topic">Topic</label>
                    <input type="text" id="upload_topic" name="topic" placeholder="e.g. PHP, MySQL, CSS" maxlength="100" value="Web Development">
                </div>

                <div class="form-group">
                    <label for="upload_course">Course (Optional)</label>
                    <select id="upload_course" name="course_id">
                        <option value="">General / Unassigned</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo (int)$course['course_id']; ?>">
                                <?php echo e($course['course_code'] . ' — ' . $course['course_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="upload_desc">Description / Study Notes</label>
                <textarea id="upload_desc" name="description" rows="3" placeholder="Summarise key concepts covered in this file"></textarea>
            </div>

            <div class="form-group">
                <label for="material_file">Select File</label>
                <input type="file" id="material_file" name="material_file" accept=".pdf,.doc,.docx,.ppt,.pptx" required>
                <p class="form-hint">Accepted formats: PDF, DOC, DOCX, PPT, PPTX. Maximum 5 MB.</p>
            </div>

            <button type="submit" name="upload_material" class="btn btn-primary" style="width: 100%;">Upload Material</button>
        </form>
    </section>

    <section class="card" aria-labelledby="filter-heading">
        <h2 id="filter-heading">Search &amp; Filter Materials</h2>
        <form method="GET" action="materials.php">
            <div class="form-group">
                <label for="search_q">Search by Title, Topic, or Description</label>
                <input type="search" id="search_q" name="q" value="<?php echo e($searchQuery); ?>" placeholder="Search materials...">
            </div>

            <div class="form-group">
                <label for="filter_course">Filter by Course</label>
                <select id="filter_course" name="course">
                    <option value="0">All Courses</option>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?php echo (int)$course['course_id']; ?>" <?php echo $filterCourse === (int)$course['course_id'] ? 'selected' : ''; ?>>
                            <?php echo e($course['course_code'] . ' — ' . $course['course_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="submit" class="btn btn-primary">Apply Filter</button>
                <a href="materials.php" class="btn btn-outline">Reset</a>
            </div>
        </form>

        <hr style="border: none; border-top: 1px solid var(--border); margin: 22px 0;">
        <h3>Connected Workflow Tip</h3>
        <p style="margin-bottom: 0;">
            Tagging your materials by topic helps keep your study plan organised. Once uploaded,
            test your understanding with a <a href="quiz.php">Diagnostic Quiz</a> or schedule revision sessions in the
            <a href="planner.php">Revision Planner</a>.
        </p>
    </section>
</div>

<section class="card" aria-labelledby="materials-list-heading">
    <h2 id="materials-list-heading">My Uploaded Materials (<?php echo count($materials); ?>)</h2>

    <?php if (count($materials) > 0): ?>
        <div style="display: flex; flex-direction: column; gap: 16px;">
            <?php foreach ($materials as $m): ?>
                <?php
                $ext = $m['file_type'] !== '' ? $m['file_type'] : strtoupper(pathinfo($m['file_name'], PATHINFO_EXTENSION));
                $diskPath = __DIR__ . '/uploads/' . basename($m['file_name']);
                $sizeBytes = (int)$m['file_size'] > 0 ? (int)$m['file_size'] : (is_file($diskPath) ? (int)filesize($diskPath) : 0);
                $editId = 'edit-material-' . (int)$m['material_id'];
                ?>
                <article style="border: 1px solid var(--border); border-radius: 10px; padding: 18px;">
                    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 12px;">
                        <div>
                            <h3 style="margin-bottom: 6px;"><?php echo e($m['title']); ?></h3>
                            <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px;">
                                <span class="badge badge-info"><?php echo e($m['topic'] ?: 'General'); ?></span>
                                <?php if (!empty($m['course_code'])): ?>
                                    <span class="badge badge-success"><?php echo e($m['course_code']); ?></span>
                                <?php endif; ?>
                                <span class="badge badge-warn"><?php echo e($ext); ?> &bull; <?php echo e(formatFileSize($sizeBytes)); ?></span>
                            </div>
                        </div>
                        <div style="font-size: 0.85rem; color: var(--text-600);">
                            Uploaded: <?php echo e(date('d M Y, H:i', strtotime($m['uploaded_at']))); ?>
                        </div>
                    </div>

                    <?php if (trim($m['description']) !== ''): ?>
                        <p style="margin-bottom: 14px;"><?php echo e($m['description']); ?></p>
                    <?php endif; ?>

                    <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                        <a class="btn btn-primary btn-sm"
                           href="uploads/<?php echo rawurlencode(basename($m['file_name'])); ?>"
                           target="_blank" rel="noopener">
                            View / Download
                        </a>

                        <button type="button" class="btn btn-outline btn-sm"
                                onclick="toggleEditPanel('<?php echo $editId; ?>')">
                            Edit Details
                        </button>

                        <a class="btn btn-secondary btn-sm"
                           href="planner.php?topic=<?php echo urlencode($m['topic'] ?: $m['title']); ?>">
                            Plan Revision
                        </a>

                        <form method="POST" action="materials.php" style="margin: 0;"
                              onsubmit="return confirm('Delete this learning material permanently?');">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                            <input type="hidden" name="material_id" value="<?php echo (int)$m['material_id']; ?>">
                            <button type="submit" name="delete_material" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </div>

                    <div id="<?php echo $editId; ?>" hidden style="margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--border);">
                        <form method="POST" action="materials.php">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                            <input type="hidden" name="material_id" value="<?php echo (int)$m['material_id']; ?>">

                            <div class="grid-3">
                                <div class="form-group">
                                    <label for="edit_title_<?php echo (int)$m['material_id']; ?>">Title</label>
                                    <input type="text" id="edit_title_<?php echo (int)$m['material_id']; ?>" name="title" value="<?php echo e($m['title']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="edit_topic_<?php echo (int)$m['material_id']; ?>">Topic</label>
                                    <input type="text" id="edit_topic_<?php echo (int)$m['material_id']; ?>" name="topic" value="<?php echo e($m['topic']); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="edit_course_<?php echo (int)$m['material_id']; ?>">Course</label>
                                    <select id="edit_course_<?php echo (int)$m['material_id']; ?>" name="course_id">
                                        <option value="">General / Unassigned</option>
                                        <?php foreach ($courses as $course): ?>
                                            <option value="<?php echo (int)$course['course_id']; ?>" <?php echo (int)$m['course_id'] === (int)$course['course_id'] ? 'selected' : ''; ?>>
                                                <?php echo e($course['course_code']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="edit_desc_<?php echo (int)$m['material_id']; ?>">Description</label>
                                <textarea id="edit_desc_<?php echo (int)$m['material_id']; ?>" name="description" rows="2"><?php echo e($m['description']); ?></textarea>
                            </div>
                            <div style="display: flex; gap: 10px;">
                                <button type="submit" name="edit_material" class="btn btn-primary btn-sm">Save Changes</button>
                                <button type="button" class="btn btn-outline btn-sm" onclick="toggleEditPanel('<?php echo $editId; ?>')">Cancel</button>
                            </div>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>No learning materials match your filter yet. Upload your first PDF, DOC, or slide deck above.</p>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

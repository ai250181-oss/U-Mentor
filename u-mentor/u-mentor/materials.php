<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "";

// Upload material
if ($_SERVER["REQUEST_METHOD"] == "POST" &&
    isset($_POST['upload_material'])) {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Invalid request.");
    }

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);

    $allowedExtensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx'];
    $maxSize = 5 * 1024 * 1024;

    if ($title == "") {
        $message = "Please enter a material title.";
        $messageType = "error";

    } elseif (!isset($_FILES['material_file']) ||
              $_FILES['material_file']['error'] != UPLOAD_ERR_OK) {

        $message = "Please select a file to upload.";
        $messageType = "error";

    } else {

        $originalName = $_FILES['material_file']['name'];
        $fileSize = $_FILES['material_file']['size'];
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($extension, $allowedExtensions)) {
            $message = "Only PDF, DOC, DOCX, PPT and PPTX files are allowed.";
            $messageType = "error";

        } elseif ($fileSize > $maxSize) {
            $message = "File size must not exceed 5MB.";
            $messageType = "error";

        } else {

            $uploadDirectory = __DIR__ . "/uploads/";

            if (!is_dir($uploadDirectory)) {
                mkdir($uploadDirectory, 0755, true);
            }

            $newFileName = uniqid("material_", true) . "." . $extension;
            $filePath = $uploadDirectory . $newFileName;

            if (move_uploaded_file($_FILES['material_file']['tmp_name'], $filePath)) {

                $stmt = $conn->prepare(
                    "INSERT INTO learning_materials
                    (user_id, title, description, file_name, uploaded_at)
                    VALUES (?, ?, ?, ?, NOW())"
                );

                $stmt->execute([
                    $user_id,
                    $title,
                    $description,
                    $newFileName
                ]);

                $message = "Material uploaded successfully!";
                $messageType = "success";

            } else {
                $message = "Unable to upload file. Please try again.";
                $messageType = "error";
            }
        }
    }
}

// Delete material
if ($_SERVER["REQUEST_METHOD"] == "POST" &&
    isset($_POST['delete_material'])) {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Invalid request.");
    }

    $material_id = (int) $_POST['material_id'];

    $stmt = $conn->prepare(
        "SELECT file_name FROM learning_materials
         WHERE material_id = ? AND user_id = ?"
    );

    $stmt->execute([$material_id, $user_id]);
    $material = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($material) {

        $filePath = __DIR__ . "/uploads/" . basename($material['file_name']);

        $delete = $conn->prepare(
            "DELETE FROM learning_materials
             WHERE material_id = ? AND user_id = ?"
        );

        $delete->execute([$material_id, $user_id]);

        if (file_exists($filePath)) {
            unlink($filePath);
        }

        $message = "Material deleted successfully!";
        $messageType = "success";

    } else {
        $message = "Material not found.";
        $messageType = "error";
    }
}

// Get student's materials
$stmt = $conn->prepare(
    "SELECT * FROM learning_materials
     WHERE user_id = ?
     ORDER BY uploaded_at DESC"
);

$stmt->execute([$user_id]);
$materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Learning Materials | U-Mentor</title>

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
            text-decoration: none;
            color: #435da8;
            font-weight: bold;
        }

        .container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .page-heading {
            margin-bottom: 25px;
        }

        .page-heading h1 {
            color: #263b70;
        }

        .upload-card, .materials-card {
            background: white;
            padding: 28px;
            border-radius: 14px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .upload-card h2, .materials-card h2 {
            color: #354b80;
            margin-top: 0;
        }

        .upload-card form {
            max-width: 100%;
            box-shadow: none;
            padding: 0;
            margin: 0;
        }

        .upload-card button {
            width: 100%;
        }

        .message {
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .success {
            color: #216e39;
            background: #e8f5e9;
        }

        .error {
            color: #c62828;
            background: #ffebee;
        }

        .material-item {
            border: 1px solid #e1e5ef;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
        }

        .material-item h3 {
            color: #354b80;
            margin-top: 0;
        }

        .material-item p {
            color: #626b7c;
        }

        .material-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }

        .view-btn, .delete-btn {
            display: inline-block;
            padding: 9px 15px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            border: none;
            cursor: pointer;
        }

        .view-btn {
            background: #435da8;
            color: white;
        }

        .delete-btn {
            background: #d9534f;
            color: white;
        }

        .delete-form {
            padding: 0;
            margin: 0;
            background: none;
            box-shadow: none;
        }

        .empty-message {
            text-align: center;
            color: #777;
            padding: 25px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 30px;
        }

        footer {
            text-align: center;
            padding: 20px;
            color: #777;
        }

        @media (max-width: 600px) {
            .container {
                margin-top: 25px;
            }

            .upload-card, .materials-card {
                padding: 20px;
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

    <div class="page-heading">
        <h1>Learning Materials</h1>
        <p>Upload and manage your study materials in one place.</p>
    </div>

    <?php if ($message != ""): ?>
        <div class="message <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- Upload Section -->
    <section class="upload-card">

        <h2>Upload New Material</h2>

        <form method="POST" enctype="multipart/form-data">

            <input type="hidden" name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <label>Material Title</label>
            <input type="text" name="title"
                   placeholder="Enter material title" required>

            <label>Description</label>
            <textarea name="description" rows="3"
                      placeholder="Enter material description"></textarea>

            <label>Select File</label>
            <input type="file" name="material_file"
                   accept=".pdf,.doc,.docx,.ppt,.pptx" required>

            <p>Accepted formats: PDF, DOC, DOCX, PPT, PPTX. Maximum 5MB.</p>

            <button type="submit" name="upload_material">
                Upload Material
            </button>

        </form>

    </section>

    <!-- Materials List -->
    <section class="materials-card">

        <h2>My Uploaded Materials</h2>

        <?php if (count($materials) > 0): ?>

            <?php foreach ($materials as $material): ?>

                <div class="material-item">

                    <h3>
                        <?php echo htmlspecialchars($material['title']); ?>
                    </h3>

                    <p>
                        <?php echo htmlspecialchars($material['description']); ?>
                    </p>

                    <p>
                        Uploaded:
                        <?php echo htmlspecialchars($material['uploaded_at']); ?>
                    </p>

                    <div class="material-actions">

                        <a class="view-btn"
                           href="uploads/<?php echo rawurlencode(basename($material['file_name'])); ?>"
                           target="_blank">
                            View / Download
                        </a>

                        <form method="POST" class="delete-form"
                              onsubmit="return confirm('Are you sure you want to delete this material?');">

                            <input type="hidden" name="csrf_token"
                                   value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                            <input type="hidden" name="material_id"
                                   value="<?php echo (int)$material['material_id']; ?>">

                            <button type="submit" name="delete_material"
                                    class="delete-btn">
                                Delete
                            </button>

                        </form>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty-message">
                <p>You have not uploaded any learning materials yet.</p>
            </div>

        <?php endif; ?>

    </section>

    <a href="dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>

</main>

<footer>
    <p>&copy; 2026 U-Mentor | AI Study Companion & Performance Reporter</p>
</footer>

</body>
</html>

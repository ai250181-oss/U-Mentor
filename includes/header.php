<?php
/**
 * Shared HTML5 Document Header
 * Variables supported before include:
 *   $pageTitle (string)
 *   $useChartJs (bool)
 *   $bodyClass (string)
 */
$docTitle = isset($pageTitle) && $pageTitle !== ''
    ? e($pageTitle) . ' | U-Mentor'
    : 'U-Mentor | AI Study Companion & Performance Reporter';
$extraBodyClass = isset($bodyClass) ? ' ' . e($bodyClass) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="U-Mentor: AI Study Companion & Performance Reporter for university students and lecturers.">
    <title><?php echo $docTitle; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <?php if (!empty($useChartJs)): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <?php endif; ?>
</head>
<body class="<?php echo trim($extraBodyClass); ?>">
<a class="skip-link" href="#main-content">Skip to main content</a>

<?php
/**
 * Public / Top Navigation Bar
 * Expects $activePage (e.g. 'home', 'about', 'contact', 'login', 'register')
 */
$active = $activePage ?? '';
$loggedIn = isLoggedIn();
$role = currentUserRole();
$dashboardUrl = ($role === 'admin') ? 'admin_lecturers.php' : (($role === 'lecturer') ? 'lecturer_dashboard.php' : 'dashboard.php');
?>
<header class="site-header">
    <nav class="top-navbar" aria-label="Primary navigation">
        <a href="index.php" class="brand-logo" aria-label="U-Mentor Home">
            <span class="brand-mark" aria-hidden="true">U</span>
            <span class="brand-text">U-<strong>Mentor</strong></span>
        </a>

        <button type="button"
                class="nav-toggle"
                id="publicNavToggle"
                aria-expanded="false"
                aria-controls="publicNavLinks"
                aria-label="Toggle navigation menu">
            <span aria-hidden="true">&#9776;</span>
        </button>

        <div class="top-nav-links" id="publicNavLinks">
            <a href="index.php" class="<?php echo $active === 'home' ? 'active' : ''; ?>">Home</a>
            <a href="about.php" class="<?php echo $active === 'about' ? 'active' : ''; ?>">About</a>
            <a href="contact.php" class="<?php echo $active === 'contact' ? 'active' : ''; ?>">Contact &amp; Feedback</a>

            <?php if ($loggedIn): ?>
                <a href="<?php echo e($dashboardUrl); ?>" class="btn btn-primary btn-sm">My Dashboard</a>
                <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline btn-sm <?php echo $active === 'login' ? 'active-btn' : ''; ?>">Login</a>
                <a href="register.php" class="btn btn-primary btn-sm <?php echo $active === 'register' ? 'active-btn' : ''; ?>">Register</a>
            <?php endif; ?>
        </div>
    </nav>
</header>

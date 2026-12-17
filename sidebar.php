<?php
/**
 * Authenticated Dashboard Layout Shell (Topbar + Responsive Sidebar)
 * Expects $activePage (e.g. 'dashboard', 'materials', 'quiz', 'analytics', 'planner', 'lecturer_dashboard', 'admin_lecturers')
 */
$active = $activePage ?? '';
$role = currentUserRole();
$userName = currentUserName();
$brandUrl = $role === 'admin' ? 'admin_lecturers.php' : ($role === 'lecturer' ? 'lecturer_dashboard.php' : 'dashboard.php');
?>
<div class="app-shell">
    <header class="app-topbar">
        <div class="app-topbar-left">
            <button type="button"
                    class="sidebar-toggle"
                    id="sidebarToggle"
                    aria-expanded="false"
                    aria-controls="appSidebar"
                    aria-label="Toggle sidebar navigation">
                <span aria-hidden="true">&#9776;</span>
            </button>
            <a href="<?php echo $brandUrl; ?>" class="brand-logo">
                <span class="brand-mark" aria-hidden="true">U</span>
                <span class="brand-text">U-<strong>Mentor</strong></span>
            </a>
        </div>

        <div class="app-topbar-right">
            <span class="role-badge role-<?php echo e($role); ?>">
                <?php echo ucfirst(e($role)); ?>
            </span>
            <span class="user-greeting">Hello, <strong><?php echo e($userName); ?></strong></span>
            <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
        </div>
    </header>

    <div class="app-body">
        <aside class="app-sidebar" id="appSidebar" aria-label="Workspace navigation">
            <div class="sidebar-section">
                <p class="sidebar-heading">
                    <?php echo $role === 'admin' ? 'Administration' : ($role === 'lecturer' ? 'Lecturer Portal' : 'Learning Cycle'); ?>
                </p>
                <ul class="sidebar-nav">
                    <?php if ($role === 'admin'): ?>
                        <li>
                            <a href="admin_lecturers.php" class="<?php echo $active === 'admin_lecturers' ? 'active' : ''; ?>">
                                <span class="nav-icon" aria-hidden="true">&#128101;</span>
                                <span>Manage Lecturers</span>
                            </a>
                        </li>
                    <?php elseif ($role === 'lecturer'): ?>
                        <li>
                            <a href="lecturer_dashboard.php" class="<?php echo $active === 'lecturer_dashboard' ? 'active' : ''; ?>">
                                <span class="nav-icon" aria-hidden="true">&#128202;</span>
                                <span>Class Overview</span>
                            </a>
                        </li>
                    <?php else: ?>
                        <li>
                            <a href="dashboard.php" class="<?php echo $active === 'dashboard' ? 'active' : ''; ?>">
                                <span class="nav-icon" aria-hidden="true">&#127968;</span>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="materials.php" class="<?php echo $active === 'materials' ? 'active' : ''; ?>">
                                <span class="nav-icon" aria-hidden="true">&#128218;</span>
                                <span>Learning Materials</span>
                            </a>
                        </li>
                        <li>
                            <a href="quiz.php" class="<?php echo $active === 'quiz' ? 'active' : ''; ?>">
                                <span class="nav-icon" aria-hidden="true">&#128221;</span>
                                <span>Diagnostic Quiz</span>
                            </a>
                        </li>
                        <li>
                            <a href="analytics.php" class="<?php echo $active === 'analytics' ? 'active' : ''; ?>">
                                <span class="nav-icon" aria-hidden="true">&#128200;</span>
                                <span>Learning Analytics</span>
                            </a>
                        </li>
                        <li>
                            <a href="planner.php" class="<?php echo $active === 'planner' ? 'active' : ''; ?>">
                                <span class="nav-icon" aria-hidden="true">&#128197;</span>
                                <span>Revision Planner</span>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="sidebar-section">
                <p class="sidebar-heading">Platform</p>
                <ul class="sidebar-nav">
                    <li>
                        <a href="index.php">
                            <span class="nav-icon" aria-hidden="true">&#127760;</span>
                            <span>Public Home</span>
                        </a>
                    </li>
                    <li>
                        <a href="about.php">
                            <span class="nav-icon" aria-hidden="true">&#8505;</span>
                            <span>About U-Mentor</span>
                        </a>
                    </li>
                    <li>
                        <a href="contact.php">
                            <span class="nav-icon" aria-hidden="true">&#128172;</span>
                            <span>Contact &amp; Feedback</span>
                        </a>
                    </li>
                    <li>
                        <a href="logout.php">
                            <span class="nav-icon" aria-hidden="true">&#128682;</span>
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </div>
        </aside>

        <div class="sidebar-backdrop" id="sidebarBackdrop" hidden></div>

        <main class="app-main" id="main-content" tabindex="-1">
<?php
// Note: closing </main></div></div> are rendered in includes/footer.php when $isAppShell = true
?>

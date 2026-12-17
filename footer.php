<?php
/**
 * Shared Footer
 * Set $isAppShell = true on authenticated pages using includes/sidebar.php
 */
if (!empty($isAppShell)):
?>
        </main>
    </div>
</div>
<?php endif; ?>

<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <strong>U-Mentor</strong> &mdash; Study Companion &amp; Performance Reporter
            <p class="footer-sub">Helping university students and lecturers monitor academic progress.</p>
        </div>
        <nav class="footer-links" aria-label="Footer navigation">
            <a href="index.php">Home</a>
            <a href="about.php">About</a>
            <a href="contact.php">Contact &amp; Feedback</a>
        </nav>
        <p class="footer-copy">&copy; <?php echo date('Y'); ?> U-Mentor Academic Platform.</p>
    </div>
</footer>

<script src="assets/js/script.js"></script>
</body>
</html>

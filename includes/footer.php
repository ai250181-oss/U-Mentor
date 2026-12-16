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
            <strong>U-Mentor</strong> &mdash; AI Study Companion &amp; Performance Reporter
            <p class="footer-sub">Supporting inclusive, accessible university learning (SDG 9, Target 9.c).</p>
        </div>
        <nav class="footer-links" aria-label="Footer navigation">
            <a href="index.php">Home</a>
            <a href="about.php">About</a>
            <a href="contact.php">Accessible Learning &amp; Feedback Centre</a>
        </nav>
        <p class="footer-copy">&copy; <?php echo date('Y'); ?> U-Mentor Academic Platform. BIC21203 Web Development.</p>
    </div>
</footer>

<script src="assets/js/script.js"></script>
</body>
</html>

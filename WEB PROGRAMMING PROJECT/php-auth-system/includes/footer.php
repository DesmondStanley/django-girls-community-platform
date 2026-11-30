</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <h4><?= e(ORG_NAME) ?></h4>
            <p><?= e(ORG_TAGLINE) ?></p>
        </div>
        <div>
            <h4>Quick links</h4>
            <?php if (is_logged_in()): ?>
                <p><a href="<?= e(u('dashboard.php')) ?>">Dashboard</a></p>
                <p><a href="<?= e(u('events.php')) ?>">Events</a></p>
                <p><a href="<?= e(u('resources.php')) ?>">Learning library</a></p>
                <p><a href="<?= e(u('community.php')) ?>">Community</a></p>
            <?php else: ?>
                <p><a href="<?= e(u('index.php')) ?>">Home</a></p>
                <p><a href="<?= e(u('login.php')) ?>">Log in</a></p>
                <p><a href="<?= e(u('register.php')) ?>">Join us</a></p>
            <?php endif; ?>
        </div>
        <div>
            <h4>Find us</h4>
            <p><?= e(ORG_LOCATION) ?></p>
            <p><?= e(ORG_EMAIL) ?></p>
        </div>
    </div>
    <div class="copyright">
        <div class="container">
            &copy; <?= e(STUDENT_FIRST_NAME) ?> <?= e(STUDENT_LAST_NAME) ?>,
            <?= e(PROGRAM) ?>, <?= e(SEMESTER) ?>, <?= e(STUDENT_ID) ?>,
            <?= e(COPYRIGHT_YEAR) ?>
        </div>
    </div>
</footer>

<script src="<?= e(u('assets/js/app.js')) ?>"></script>
</body>
</html>

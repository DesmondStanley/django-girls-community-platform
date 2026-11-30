<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
$email  = '';
$locked = ($_SESSION['lock_until'] ?? 0) > time();

if (is_post()) {
    if ($locked) {
        $errors[] = 'Too many failed attempts. Please wait a minute and try again.';
    } else {
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $user     = q_one('SELECT id, full_name, password_hash, last_login, status FROM users WHERE email = ?', [$email]);

        if ($user && password_verify($password, $user['password_hash'])) {
            if ($user['status'] !== 'active') {
                $errors[] = 'This account has been suspended. Please contact an administrator.';
            } else {
                // Successful login: start a fresh session id.
                session_regenerate_id(true);
                $_SESSION['user_id']        = (int) $user['id'];
                $_SESSION['previous_login'] = $user['last_login'];
                unset($_SESSION['attempts'], $_SESSION['lock_until']);

                if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                }
                q('UPDATE users SET last_login = NOW() WHERE id = ?', [$user['id']]);

                // Return to the page they were trying to open (only simple local page names).
                $next = $_SESSION['next'] ?? '';
                unset($_SESSION['next']);
                if ($next !== '' && preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9_=&%.-]*)?$/', $next)) {
                    redirect($next);
                }
                redirect('dashboard.php');
            }
        } else {
            // Same message for a wrong email or a wrong password.
            $_SESSION['attempts'] = ($_SESSION['attempts'] ?? 0) + 1;
            if ($_SESSION['attempts'] >= 5) {
                $_SESSION['lock_until'] = time() + 60;
                $_SESSION['attempts']   = 0;
            }
            $errors[] = 'Incorrect email address or password.';
        }
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>

<section class="auth container">
    <aside class="auth-side">
        <h2>Welcome back</h2>
        <p>Log in to see your events, your learning progress and what is new in the community.</p>
        <ul>
            <li><?= icon('check') ?> Your personal dashboard</li>
            <li><?= icon('check') ?> Event registrations in one place</li>
            <li><?= icon('check') ?> Secure, hashed passwords</li>
        </ul>
    </aside>
    <div class="auth-main">
        <h2>Log in to your account</h2>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php" novalidate>
            <?= csrf_field() ?>

            <label for="email">Email address</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" autocomplete="email" required>

            <label for="password">Password</label>
            <div class="pw">
                <input type="password" id="password" name="password" placeholder="Your password" autocomplete="current-password" required>
                <button type="button" aria-label="Show password" data-pw-toggle><?= icon('eye') ?></button>
            </div>

            <button type="submit" class="btn btn-block">Log in</button>
        </form>

        <p class="form-note">New here? <a href="register.php">Create an account</a></p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

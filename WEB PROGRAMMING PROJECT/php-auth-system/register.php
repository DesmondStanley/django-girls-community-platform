<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
$name   = '';
$email  = '';

if (is_post()) {
    $name     = trim($_POST['full_name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Please enter your full name (up to 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Your password must be at least 8 characters and contain a letter and a number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors && q_one('SELECT id FROM users WHERE email = ?', [$email])) {
        $errors[] = 'An account with this email address already exists. Try logging in instead.';
    }

    if (!$errors) {
        // Never store the plain text password.
        q('INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)',
          [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        $id = (int) db()->lastInsertId();

        // Sign the new member straight in and take them to set up their profile.
        session_regenerate_id(true);
        $_SESSION['user_id']        = $id;
        $_SESSION['previous_login'] = null;
        q('UPDATE users SET last_login = NOW() WHERE id = ?', [$id]);

        set_flash('success', 'Welcome to ' . ORG_NAME . '! Pick your interests to personalise your dashboard.');
        redirect('profile_edit.php?welcome=1');
    }
}

$pageTitle = 'Join us';
$navKey = 'register.php';
require __DIR__ . '/includes/header.php';
?>

<section class="auth container">
    <aside class="auth-side">
        <h2>Join <?= e(ORG_NAME) ?></h2>
        <p>Create a free account and start learning with the community.</p>
        <ul>
            <li><?= icon('check') ?> Free workshops and training</li>
            <li><?= icon('check') ?> A learning library with progress tracking</li>
            <li><?= icon('check') ?> Mentors and a friendly forum</li>
        </ul>
    </aside>
    <div class="auth-main">
        <h2>Create your account</h2>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="register.php" novalidate>
            <?= csrf_field() ?>

            <label for="full_name">Full name</label>
            <input type="text" id="full_name" name="full_name" value="<?= e($name) ?>" placeholder="e.g. Fatmata Kamara" autocomplete="name" required>

            <label for="email">Email address</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" autocomplete="email" required>

            <label for="password">Password</label>
            <div class="pw">
                <input type="password" id="password" name="password" placeholder="At least 8 characters, with a letter and a number" autocomplete="new-password" data-strength required>
                <button type="button" aria-label="Show password" data-pw-toggle><?= icon('eye') ?></button>
            </div>
            <div class="strength"><span></span></div>

            <label for="confirm_password">Confirm password</label>
            <div class="pw">
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Type the password again" autocomplete="new-password" required>
                <button type="button" aria-label="Show password" data-pw-toggle><?= icon('eye') ?></button>
            </div>

            <button type="submit" class="btn btn-block">Create account</button>
        </form>

        <p class="form-note">Already have an account? <a href="login.php">Log in</a></p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

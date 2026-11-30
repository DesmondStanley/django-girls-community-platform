<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$me     = current_user();
$uid    = (int) $me['id'];
$errors = [];
$pwErrors = [];
$welcome = isset($_GET['welcome']);

if (is_post()) {
    $action = $_POST['action'] ?? 'details';

    if ($action === 'details') {
        $name     = trim($_POST['full_name'] ?? '');
        $bio      = trim($_POST['bio'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $level    = $_POST['skill_level'] ?? 'beginner';
        $picked   = array_values(array_intersect($INTERESTS, (array) ($_POST['interests'] ?? [])));
        $mentor   = isset($_POST['is_mentor']) ? 1 : 0;

        if ($name === '' || mb_strlen($name) > 100) { $errors[] = 'Please enter your full name (up to 100 characters).'; }
        if (mb_strlen($bio) > 600)      { $errors[] = 'Your bio can be up to 600 characters.'; }
        if (mb_strlen($location) > 100) { $errors[] = 'Your location can be up to 100 characters.'; }
        if (!isset($LEVELS[$level]))    { $level = 'beginner'; }

        $newAvatar = null;
        if (!$errors) {
            [$newAvatar, $avatarError] = save_avatar($_FILES['avatar'] ?? []);
            if ($avatarError) { $errors[] = $avatarError; }
        }

        if (!$errors) {
            $avatarName = $me['avatar'];
            if ($newAvatar) {
                delete_avatar($me['avatar']);
                $avatarName = $newAvatar;
            } elseif (isset($_POST['remove_avatar'])) {
                delete_avatar($me['avatar']);
                $avatarName = null;
            }
            q('UPDATE users SET full_name = ?, bio = ?, location = ?, skill_level = ?, interests = ?, is_mentor = ?, avatar = ? WHERE id = ?',
              [$name, $bio, $location ?: null, $level, implode(',', $picked), $mentor, $avatarName, $uid]);
            set_flash('success', 'Your profile has been saved.');
            redirect($welcome ? 'dashboard.php' : 'profile.php');
        }
        // Keep what they typed if something went wrong.
        $me = array_merge($me, ['full_name' => $name, 'bio' => $bio, 'location' => $location, 'skill_level' => $level,
                                'interests' => implode(',', $picked), 'is_mentor' => $mentor]);
    }

    if ($action === 'password') {
        $row = q_one('SELECT password_hash FROM users WHERE id = ?', [$uid]);
        $new = $_POST['new_password'] ?? '';
        if (!password_verify($_POST['current_password'] ?? '', $row['password_hash'])) { $pwErrors[] = 'Your current password is not correct.'; }
        if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) {
            $pwErrors[] = 'Your new password must be at least 8 characters and contain a letter and a number.';
        }
        if ($new !== ($_POST['confirm_password'] ?? '')) { $pwErrors[] = 'The two new passwords do not match.'; }
        if (!$pwErrors) {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $uid]);
            session_regenerate_id(true);
            set_flash('success', 'Your password has been changed.');
            redirect('profile_edit.php');
        }
    }
}

$mine = interests_of($me);
$pageTitle = 'Edit profile';
$navKey = 'profile.php-me';
require __DIR__ . '/includes/header.php';
page_head($welcome ? 'Tell us about yourself' : 'Edit profile', $welcome ? 'Pick your interests and we will tailor your dashboard.' : 'Keep your details up to date so other members can get to know you.');
?>

<div class="container">
    <div class="two-col">
        <form class="card" method="post" action="profile_edit.php<?= $welcome ? '?welcome=1' : '' ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="details">
            <h2>Your details</h2>

            <?php if ($errors): ?>
                <div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
            <?php endif; ?>

            <label>Profile picture</label>
            <div class="avatar-upload">
                <div data-avatar-preview><?= avatar($me, 'lg') ?></div>
                <div>
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-avatar-input>
                    <div class="hint">JPG, PNG or WebP, up to 2 MB.</div>
                    <?php if ($me['avatar']): ?>
                        <label class="row" style="margin:8px 0 0;font-weight:500"><input type="checkbox" name="remove_avatar" value="1"> Remove my current picture</label>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-grid">
                <div><label for="full_name">Full name</label>
                    <input type="text" id="full_name" name="full_name" value="<?= e($me['full_name']) ?>" required></div>
                <div><label for="location">Location</label>
                    <input type="text" id="location" name="location" value="<?= e($me['location']) ?>" placeholder="e.g. Freetown"></div>
                <div class="full"><label for="bio">Short bio</label>
                    <textarea id="bio" name="bio" maxlength="600" placeholder="What are you learning, and what would you like to build?"><?= e($me['bio']) ?></textarea></div>
                <div><label for="skill_level">Experience level</label>
                    <select id="skill_level" name="skill_level">
                        <?php foreach ($LEVELS as $k => $label): ?>
                            <option value="<?= e($k) ?>" <?= $me['skill_level'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select></div>
            </div>

            <label>Your interests</label>
            <div class="check-chips">
                <?php foreach ($INTERESTS as $topic): ?>
                    <label><input type="checkbox" name="interests[]" value="<?= e($topic) ?>" <?= in_array($topic, $mine, true) ? 'checked' : '' ?>><span><?= e($topic) ?></span></label>
                <?php endforeach; ?>
            </div>
            <div class="hint">We use these to choose the events and lessons shown on your dashboard.</div>

            <label class="switch" style="margin-top:20px">
                <input type="checkbox" name="is_mentor" value="1" <?= $me['is_mentor'] ? 'checked' : '' ?>>
                <span>I am happy to mentor newer members<br><small class="muted" style="font-weight:500">You will appear in the mentor list and can accept or decline requests.</small></span>
            </label>

            <div class="row" style="margin-top:24px">
                <button type="submit" class="btn">Save changes</button>
                <a class="btn btn-outline" href="<?= $welcome ? 'dashboard.php' : 'profile.php' ?>"><?= $welcome ? 'Skip for now' : 'Cancel' ?></a>
            </div>
        </form>

        <form class="card" method="post" action="profile_edit.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <h2>Change password</h2>
            <?php if ($pwErrors): ?>
                <div class="alert alert-error"><?php foreach ($pwErrors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
            <?php endif; ?>
            <label for="current_password">Current password</label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
            <label for="new_password">New password</label>
            <input type="password" id="new_password" name="new_password" autocomplete="new-password" required>
            <div class="hint">At least 8 characters with a letter and a number.</div>
            <label for="confirm_password">Confirm new password</label>
            <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
            <button type="submit" class="btn btn-outline btn-block">Update password</button>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

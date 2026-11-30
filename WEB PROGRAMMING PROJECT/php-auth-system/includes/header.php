<?php
// Set $pageTitle (and optionally $navKey) before including this file.
$pageTitle = $pageTitle ?? 'Home';
$me        = current_user();
$flash     = get_flash();
$script    = basename($_SERVER['PHP_SELF']);
$navKey    = $navKey ?? $script;

$logoUrl = null;
foreach (['png', 'jpg', 'jpeg', 'svg', 'webp'] as $ext) {
    if (file_exists(__DIR__ . '/../assets/img/logo.' . $ext)) {
        $logoUrl = 'assets/img/logo.' . $ext;
        break;
    }
}

$links = [
    ['dashboard.php', 'Dashboard', 'grid'],
    ['events.php',    'Events',    'calendar'],
    ['resources.php', 'Learn',     'book'],
    ['community.php', 'Community', 'message'],
    ['mentors.php',   'Mentors',   'mentor'],
    ['members.php',   'Members',   'users'],
];
$groups = [
    'dashboard.php' => ['dashboard.php'],
    'events.php'    => ['events.php', 'event.php'],
    'resources.php' => ['resources.php'],
    'community.php' => ['community.php', 'thread.php'],
    'mentors.php'   => ['mentors.php'],
    'members.php'   => ['members.php', 'profile.php'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(ORG_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(u('assets/img/logo.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?= e(u('assets/css/style.css')) ?>">
</head>
<body>
<a class="skip" href="#content">Skip to content</a>

<header class="nav">
    <div class="container nav-inner">
        <a class="brand" href="<?= e(u($me ? 'dashboard.php' : 'index.php')) ?>" aria-label="<?= e(ORG_NAME) ?> home">
            <?php if ($logoUrl): ?>
                <img src="<?= e(u($logoUrl)) ?>" alt="Django Girls logo" class="logo">
            <?php else: ?>
                <span class="logo-text">Django Girls</span>
            <?php endif; ?>
        </a>

        <button class="nav-toggle" type="button" aria-label="Open menu" aria-expanded="false" data-nav-toggle><?= icon('menu') ?></button>

        <nav class="nav-links" id="navLinks" aria-label="Main">
            <?php if ($me): ?>
                <?php foreach ($links as [$href, $label, $ico]): ?>
                    <a href="<?= e(u($href)) ?>" class="<?= in_array($navKey, $groups[$href], true) ? 'active' : '' ?>"><?= icon($ico) ?> <?= e($label) ?></a>
                <?php endforeach; ?>
            <?php else: ?>
                <a href="<?= e(u('index.php')) ?>" class="<?= $navKey === 'index.php' ? 'active' : '' ?>">Home</a>
                <a href="<?= e(u('login.php')) ?>" class="<?= $navKey === 'login.php' ? 'active' : '' ?>">Log in</a>
                <a href="<?= e(u('register.php')) ?>" class="btn btn-sm"><?= e('Join us') ?></a>
            <?php endif; ?>
        </nav>

        <?php if ($me): ?>
            <div class="usermenu" data-menu>
                <button class="usermenu-btn" type="button" aria-haspopup="true" aria-expanded="false" data-menu-btn>
                    <?= avatar($me, 'sm') ?>
                    <span class="usermenu-name"><?= e(explode(' ', $me['full_name'])[0]) ?></span>
                    <?= icon('chevron') ?>
                </button>
                <div class="menu" role="menu">
                    <a role="menuitem" href="<?= e(u('profile.php')) ?>"><?= icon('user') ?> My profile</a>
                    <a role="menuitem" href="<?= e(u('profile_edit.php')) ?>"><?= icon('settings') ?> Edit profile</a>
                    <?php if ($me['role'] === 'admin'): ?>
                        <a role="menuitem" href="<?= e(u('admin/index.php')) ?>"><?= icon('shield') ?> Admin panel</a>
                    <?php endif; ?>
                    <form method="post" action="<?= e(u('logout.php')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" role="menuitem"><?= icon('logout') ?> Log out</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</header>

<?php if ($flash): ?>
    <div class="toasts" aria-live="polite">
        <div class="toast toast-<?= e($flash['type']) ?>" role="status">
            <?= icon($flash['type'] === 'success' ? 'done' : 'x') ?>
            <span><?= e($flash['message']) ?></span>
            <button type="button" aria-label="Dismiss" data-toast-close><?= icon('x') ?></button>
        </div>
    </div>
<?php endif; ?>

<main id="content">

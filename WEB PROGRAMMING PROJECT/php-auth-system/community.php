<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$me = current_user();
$errors = [];
$form = ['category' => 'General', 'title' => '', 'body' => ''];

if (is_post()) {
    $form['category'] = $_POST['category'] ?? '';
    $form['title']    = trim($_POST['title'] ?? '');
    $form['body']     = trim($_POST['body'] ?? '');

    if (!in_array($form['category'], $FORUM_CATS, true)) { $errors[] = 'Please choose a category.'; }
    if (mb_strlen($form['title']) < 3 || mb_strlen($form['title']) > 150) { $errors[] = 'Give your discussion a title between 3 and 150 characters.'; }
    if (mb_strlen($form['body']) < 5 || mb_strlen($form['body']) > 5000)  { $errors[] = 'Your message should be between 5 and 5000 characters.'; }

    if (!$errors) {
        q('INSERT INTO threads (user_id, category, title, body) VALUES (?, ?, ?, ?)',
          [$me['id'], $form['category'], $form['title'], $form['body']]);
        set_flash('success', 'Your discussion has been posted.');
        redirect('thread.php?id=' . (int) db()->lastInsertId());
    }
}

$cat = in_array($_GET['category'] ?? '', $FORUM_CATS, true) ? $_GET['category'] : '';
$sql = 'SELECT t.*, u.full_name, u.avatar,
               (SELECT COUNT(*) FROM posts p WHERE p.thread_id = t.id) AS replies,
               COALESCE((SELECT MAX(created_at) FROM posts p WHERE p.thread_id = t.id), t.created_at) AS last_activity
        FROM threads t JOIN users u ON u.id = t.user_id'
     . ($cat !== '' ? ' WHERE t.category = ?' : '')
     . ' ORDER BY t.pinned DESC, last_activity DESC LIMIT 60';
$threads = q_all($sql, $cat !== '' ? [$cat] : []);

$pageTitle = 'Community';
require __DIR__ . '/includes/header.php';
page_head('Community', 'Ask questions, share what you are building and help each other grow.');
?>
<div class="container">
    <details class="composer" <?= $errors ? 'open' : '' ?>>
        <summary><span class="icon-badge"><?= icon('plus') ?></span> Start a new discussion</summary>
        <?php if ($errors): ?>
            <div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
        <?php endif; ?>
        <form method="post" action="community.php">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div><label for="title">Title</label>
                    <input type="text" id="title" name="title" maxlength="150" value="<?= e($form['title']) ?>" placeholder="What would you like to talk about?" required></div>
                <div><label for="category">Category</label>
                    <select id="category" name="category">
                        <?php foreach ($FORUM_CATS as $c): ?><option <?= $form['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
                    </select></div>
            </div>
            <label for="body">Message</label>
            <textarea id="body" name="body" maxlength="5000" placeholder="Share the details so others can help." required><?= e($form['body']) ?></textarea>
            <button class="btn" style="margin-top:14px" type="submit">Post discussion</button>
        </form>
    </details>

    <div class="toolbar">
        <div class="search"><?= icon('search') ?><input type="search" placeholder="Search discussions" aria-label="Search discussions" data-live-search></div>
        <div class="tabs">
            <a href="community.php" class="<?= $cat === '' ? 'active' : '' ?>">All</a>
            <?php foreach ($FORUM_CATS as $c): ?>
                <a href="community.php?category=<?= urlencode($c) ?>" class="<?= $cat === $c ? 'active' : '' ?>"><?= e($c) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($threads): ?>
    <div class="card thread-list" style="padding:6px 0">
        <?php foreach ($threads as $t): ?>
            <a class="thread" href="thread.php?id=<?= (int) $t['id'] ?>" data-search="<?= e(mb_strtolower($t['title'] . ' ' . $t['full_name'] . ' ' . $t['category'])) ?>">
                <?= avatar($t) ?>
                <div class="grow">
                    <h3><?php if ($t['pinned']): ?><span class="badge badge-warn"><?= icon('pinned') ?> Pinned</span> <?php endif; ?><?= e($t['title']) ?></h3>
                    <div class="muted small"><span class="chip" style="margin:0 6px 0 0"><?= e($t['category']) ?></span><?= e($t['full_name']) ?> &middot; active <?= e(time_ago($t['last_activity'])) ?></div>
                </div>
                <div class="replies"><b><?= (int) $t['replies'] ?></b>repl<?= (int) $t['replies'] === 1 ? 'y' : 'ies' ?></div>
            </a>
        <?php endforeach; ?>
    </div>
    <div data-no-results class="hidden"><?= empty_state('search', 'No discussions match', 'Try different words.') ?></div>
    <?php else: ?>
        <div class="card"><?= empty_state('message', 'No discussions yet', 'Be the first to start a conversation in this category.') ?></div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

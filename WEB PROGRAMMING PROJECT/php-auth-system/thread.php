<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$me = current_user();
$id = (int) ($_GET['id'] ?? 0);
$thread = q_one('SELECT t.*, u.full_name, u.avatar, u.role FROM threads t JOIN users u ON u.id = t.user_id WHERE t.id = ?', [$id]);
if (!$thread) {
    set_flash('error', 'That discussion could not be found.');
    redirect('community.php');
}
$admin = $me['role'] === 'admin';
$error = '';

if (is_post()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'reply') {
        $body = trim($_POST['body'] ?? '');
        if (mb_strlen($body) < 1 || mb_strlen($body) > 3000) {
            $error = 'Please write a reply of up to 3000 characters.';
        } else {
            q('INSERT INTO posts (thread_id, user_id, body) VALUES (?, ?, ?)', [$id, $me['id'], $body]);
            set_flash('success', 'Your reply has been posted.');
            redirect('thread.php?id=' . $id . '#last');
        }
    }
    if ($action === 'delete_post') {
        $post = q_one('SELECT * FROM posts WHERE id = ? AND thread_id = ?', [(int) ($_POST['post_id'] ?? 0), $id]);
        if ($post && ($admin || (int) $post['user_id'] === (int) $me['id'])) {
            q('DELETE FROM posts WHERE id = ?', [$post['id']]);
            set_flash('success', 'Reply deleted.');
        }
        redirect('thread.php?id=' . $id);
    }
    if ($action === 'delete_thread' && ($admin || (int) $thread['user_id'] === (int) $me['id'])) {
        q('DELETE FROM threads WHERE id = ?', [$id]);
        set_flash('success', 'Discussion deleted.');
        redirect('community.php');
    }
}

$posts = q_all('SELECT p.*, u.full_name, u.avatar, u.role FROM posts p JOIN users u ON u.id = p.user_id WHERE p.thread_id = ? ORDER BY p.created_at, p.id', [$id]);

$pageTitle = $thread['title'];
$navKey = 'community.php';
require __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div class="container">
        <a href="community.php" class="small" style="color:#cfeae5"><?= icon('arrow') ?> All discussions</a>
        <h1 style="margin-top:10px"><?= e($thread['title']) ?></h1>
        <span class="chip"><?= e($thread['category']) ?></span>
    </div>
</section>

<div class="container" style="max-width:860px">
    <div class="card">
        <div class="post">
            <a href="profile.php?id=<?= (int) $thread['user_id'] ?>"><?= avatar($thread) ?></a>
            <div class="post-body">
                <div class="post-meta">
                    <a href="profile.php?id=<?= (int) $thread['user_id'] ?>"><?= e($thread['full_name']) ?></a>
                    <?php if ($thread['role'] === 'admin'): ?><span class="badge badge-brand">Admin</span><?php endif; ?>
                    <span class="muted small"><?= e(time_ago($thread['created_at'])) ?></span>
                    <?php if ($admin || (int) $thread['user_id'] === (int) $me['id']): ?>
                        <form method="post" class="inline-form" style="margin-left:auto" data-confirm="Delete this whole discussion and its replies?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete_thread">
                            <button class="icon-btn danger" type="submit" aria-label="Delete discussion"><?= icon('trash') ?></button>
                        </form>
                    <?php endif; ?>
                </div>
                <p><?= nl($thread['body']) ?></p>
            </div>
        </div>

        <h3 style="margin-top:10px"><?= count($posts) ?> repl<?= count($posts) === 1 ? 'y' : 'ies' ?></h3>
        <?php foreach ($posts as $i => $p): ?>
            <div class="post" <?= $i === count($posts) - 1 ? 'id="last"' : '' ?>>
                <a href="profile.php?id=<?= (int) $p['user_id'] ?>"><?= avatar($p) ?></a>
                <div class="post-body">
                    <div class="post-meta">
                        <a href="profile.php?id=<?= (int) $p['user_id'] ?>"><?= e($p['full_name']) ?></a>
                        <?php if ($p['role'] === 'admin'): ?><span class="badge badge-brand">Admin</span><?php endif; ?>
                        <span class="muted small"><?= e(time_ago($p['created_at'])) ?></span>
                        <?php if ($admin || (int) $p['user_id'] === (int) $me['id']): ?>
                            <form method="post" class="inline-form" style="margin-left:auto" data-confirm="Delete this reply?">
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete_post"><input type="hidden" name="post_id" value="<?= (int) $p['id'] ?>">
                                <button class="icon-btn danger" type="submit" aria-label="Delete reply"><?= icon('trash') ?></button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <p style="margin:0"><?= nl($p['body']) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <form class="card" method="post" action="thread.php?id=<?= $id ?>" style="margin-top:20px">
        <?= csrf_field() ?><input type="hidden" name="action" value="reply">
        <h3>Add your reply</h3>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <div class="row" style="align-items:flex-start;flex-wrap:nowrap">
            <?= avatar($me) ?>
            <textarea name="body" maxlength="3000" placeholder="Write something helpful or encouraging" aria-label="Your reply" required></textarea>
        </div>
        <button class="btn" style="margin-top:12px" type="submit">Post reply</button>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

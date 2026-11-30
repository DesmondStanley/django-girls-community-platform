<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if (is_post()) {
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        q('DELETE FROM threads WHERE id = ?', [$id]);
        set_flash('success', 'Discussion deleted.');
    } elseif (($_POST['action'] ?? '') === 'pin') {
        q('UPDATE threads SET pinned = 1 - pinned WHERE id = ?', [$id]);
        set_flash('success', 'Pinned status changed.');
    }
    redirect('community.php');
}

$threads = q_all('SELECT t.*, u.full_name, (SELECT COUNT(*) FROM posts p WHERE p.thread_id = t.id) AS replies
                  FROM threads t JOIN users u ON u.id = t.user_id ORDER BY t.pinned DESC, t.created_at DESC');

$pageTitle = 'Moderate community';
$navKey = 'admin';
require __DIR__ . '/../includes/header.php';
page_head('Moderate community', 'Pin important discussions and remove anything that breaks the community rules.');
admin_tabs('community');
?>
<div class="container">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Discussion</th><th>Author</th><th>Replies</th><th>Posted</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($threads as $t): ?>
                <tr>
                    <td><?= $t['pinned'] ? '<span class="badge badge-warn">Pinned</span> ' : '' ?><a href="../thread.php?id=<?= (int) $t['id'] ?>"><strong><?= e($t['title']) ?></strong></a>
                        <div class="muted small"><?= e($t['category']) ?></div></td>
                    <td><?= e($t['full_name']) ?></td>
                    <td><?= (int) $t['replies'] ?></td>
                    <td class="small"><?= e(time_ago($t['created_at'])) ?></td>
                    <td><div class="row">
                        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="pin"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                            <button class="btn btn-outline btn-sm" type="submit"><?= $t['pinned'] ? 'Unpin' : 'Pin' ?></button></form>
                        <form method="post" class="inline-form" data-confirm="Delete this discussion and its replies?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                            <button class="icon-btn danger" type="submit" aria-label="Delete <?= e($t['title']) ?>"><?= icon('trash') ?></button></form>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$threads): ?><tr><td colspan="5"><?= empty_state('message', 'No discussions', 'Nothing to moderate yet.') ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

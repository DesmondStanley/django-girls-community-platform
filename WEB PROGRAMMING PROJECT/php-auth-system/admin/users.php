<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$me = current_user();

if (is_post()) {
    $id = (int) ($_POST['id'] ?? 0);
    $target = q_one('SELECT * FROM users WHERE id = ?', [$id]);
    if (!$target) {
        set_flash('error', 'Member not found.');
    } elseif ($id === (int) $me['id']) {
        set_flash('error', 'You cannot change your own account here. Use Edit profile instead.');
    } else {
        switch ($_POST['action'] ?? '') {
            case 'role':
                $role = $target['role'] === 'admin' ? 'member' : 'admin';
                q('UPDATE users SET role = ? WHERE id = ?', [$role, $id]);
                set_flash('success', $target['full_name'] . ' is now ' . ($role === 'admin' ? 'an administrator.' : 'a regular member.'));
                break;
            case 'status':
                $status = $target['status'] === 'active' ? 'suspended' : 'active';
                q('UPDATE users SET status = ? WHERE id = ?', [$status, $id]);
                set_flash('success', $target['full_name'] . ($status === 'suspended' ? ' has been suspended.' : ' has been reactivated.'));
                break;
            case 'delete':
                delete_avatar($target['avatar']);
                q('DELETE FROM users WHERE id = ?', [$id]);
                set_flash('success', $target['full_name'] . ' has been deleted.');
                break;
        }
    }
    redirect('users.php' . (!empty($_GET['q']) ? '?q=' . urlencode($_GET['q']) : ''));
}

$term = trim($_GET['q'] ?? '');
$users = $term !== ''
    ? q_all('SELECT * FROM users WHERE full_name LIKE ? OR email LIKE ? ORDER BY created_at DESC', ["%$term%", "%$term%"])
    : q_all('SELECT * FROM users ORDER BY created_at DESC');

$pageTitle = 'Manage members';
$navKey = 'admin';
require __DIR__ . '/../includes/header.php';
page_head('Manage members', 'Promote, suspend or remove accounts.');
admin_tabs('users');
?>
<div class="container">
    <form class="toolbar" method="get">
        <div class="search"><?= icon('search') ?><input type="search" name="q" value="<?= e($term) ?>" placeholder="Search by name or email" aria-label="Search members"></div>
        <button class="btn btn-outline btn-sm" type="submit">Search</button>
        <span class="muted small"><?= count($users) ?> account<?= count($users) === 1 ? '' : 's' ?></span>
    </form>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Member</th><th>Role</th><th>Status</th><th>Joined</th><th>Last login</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): $self = (int) $u['id'] === (int) $me['id']; ?>
                <tr>
                    <td><div class="row"><?= avatar($u, 'sm') ?><div><strong><?= e($u['full_name']) ?></strong><div class="muted small"><?= e($u['email']) ?></div></div></div></td>
                    <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-brand' : '' ?>"><?= e(ucfirst($u['role'])) ?></span><?= $u['is_mentor'] ? ' <span class="badge badge-warn">Mentor</span>' : '' ?></td>
                    <td><span class="badge <?= $u['status'] === 'active' ? 'badge-ok' : 'badge-danger' ?>"><?= e(ucfirst($u['status'])) ?></span></td>
                    <td class="small"><?= e(date('j M Y', strtotime($u['created_at']))) ?></td>
                    <td class="small"><?= $u['last_login'] ? e(time_ago($u['last_login'])) : 'Never' ?></td>
                    <td>
                        <?php if ($self): ?><span class="muted small">This is you</span><?php else: ?>
                        <div class="row">
                            <form method="post" class="inline-form" data-confirm="<?= $u['role'] === 'admin' ? 'Remove administrator rights?' : 'Make this member an administrator?' ?>">
                                <?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                <button class="btn btn-outline btn-sm" type="submit"><?= $u['role'] === 'admin' ? 'Make member' : 'Make admin' ?></button></form>
                            <form method="post" class="inline-form">
                                <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                <button class="btn btn-outline btn-sm" type="submit"><?= $u['status'] === 'active' ? 'Suspend' : 'Reactivate' ?></button></form>
                            <form method="post" class="inline-form" data-confirm="Delete this account and all of its activity? This cannot be undone.">
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                <button class="icon-btn danger" type="submit" aria-label="Delete <?= e($u['full_name']) ?>"><?= icon('trash') ?></button></form>
                        </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

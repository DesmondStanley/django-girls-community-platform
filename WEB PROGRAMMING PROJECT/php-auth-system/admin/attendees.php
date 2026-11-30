<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$id = (int) ($_GET['event'] ?? 0);
$ev = q_one('SELECT * FROM events WHERE id = ?', [$id]);
if (!$ev) {
    set_flash('error', 'Event not found.');
    redirect('events.php');
}

if (is_post()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'set') {
        $status = $_POST['status'] ?? '';
        if (in_array($status, ['registered', 'attended', 'missed', 'cancelled'], true)) {
            q('UPDATE event_registrations SET status = ? WHERE event_id = ? AND user_id = ?', [$status, $id, (int) ($_POST['user_id'] ?? 0)]);
            set_flash('success', 'Attendance updated.');
        }
    } elseif ($action === 'all_attended') {
        q("UPDATE event_registrations SET status = 'attended' WHERE event_id = ? AND status = 'registered'", [$id]);
        set_flash('success', 'Everyone who registered is now marked as attended.');
    }
    redirect('attendees.php?event=' . $id);
}

$list = q_all('SELECT r.*, u.full_name, u.email, u.avatar FROM event_registrations r JOIN users u ON u.id = r.user_id WHERE r.event_id = ? ORDER BY r.registered_at', [$id]);
$badge = ['registered' => '', 'attended' => 'badge-ok', 'missed' => 'badge-danger', 'cancelled' => 'badge-warn'];

$pageTitle = 'Attendance';
$navKey = 'admin';
require __DIR__ . '/../includes/header.php';
page_head($ev['title'], date('l, j F Y, g:i A', strtotime($ev['starts_at'])) . ' at ' . $ev['location'],
    '<a class="btn btn-light btn-sm" href="events.php">Back to events</a>');
admin_tabs('events');
?>
<div class="container">
    <div class="toolbar spread">
        <span class="muted"><?= count($list) ?> registration<?= count($list) === 1 ? '' : 's' ?></span>
        <form method="post" data-confirm="Mark everyone who is still 'registered' as attended?">
            <?= csrf_field() ?><input type="hidden" name="action" value="all_attended">
            <button class="btn btn-sm" type="submit"><?= icon('check') ?> Mark all as attended</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Member</th><th>Registered</th><th>Status</th><th>Update</th></tr></thead>
            <tbody>
            <?php foreach ($list as $r): ?>
                <tr>
                    <td><div class="row"><?= avatar($r, 'sm') ?><div><strong><?= e($r['full_name']) ?></strong><div class="muted small"><?= e($r['email']) ?></div></div></div></td>
                    <td class="small"><?= e(date('j M Y', strtotime($r['registered_at']))) ?></td>
                    <td><span class="badge <?= $badge[$r['status']] ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                    <td><form method="post" class="row" style="flex-wrap:nowrap">
                        <?= csrf_field() ?><input type="hidden" name="action" value="set"><input type="hidden" name="user_id" value="<?= (int) $r['user_id'] ?>">
                        <select name="status" style="width:auto;padding:7px 10px" aria-label="Status for <?= e($r['full_name']) ?>">
                            <?php foreach (['registered', 'attended', 'missed', 'cancelled'] as $s): ?><option value="<?= $s ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
                        </select>
                        <button class="btn btn-outline btn-sm" type="submit">Save</button>
                    </form></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$list): ?><tr><td colspan="4"><?= empty_state('users', 'Nobody has registered yet', 'Registrations will appear here as members sign up.') ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

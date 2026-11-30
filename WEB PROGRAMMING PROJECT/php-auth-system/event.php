<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$uid = (int) current_user()['id'];
$id  = (int) ($_GET['id'] ?? 0);
$ev  = q_one('SELECT * FROM events WHERE id = ?', [$id]);
if (!$ev) {
    set_flash('error', 'That event could not be found.');
    redirect('events.php');
}

$past  = strtotime($ev['starts_at']) < time();
$taken = fn() => (int) q_val("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status IN ('registered','attended')", [$id]);
$mine  = q_one('SELECT * FROM event_registrations WHERE event_id = ? AND user_id = ?', [$id, $uid]);
$isIn  = $mine && in_array($mine['status'], ['registered', 'attended'], true);

if (is_post()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'register') {
        if ($past)                          { set_flash('error', 'This event has already happened.'); }
        elseif ($isIn)                      { set_flash('success', 'You are already registered.'); }
        elseif ($taken() >= $ev['capacity']) { set_flash('error', 'Sorry, this event is fully booked.'); }
        else {
            q("INSERT INTO event_registrations (event_id, user_id) VALUES (?, ?)
               ON DUPLICATE KEY UPDATE status = 'registered', registered_at = NOW()", [$id, $uid]);
            set_flash('success', 'You are registered for ' . $ev['title'] . '. See you there!');
        }
    } elseif ($action === 'cancel' && $mine && $mine['status'] === 'registered' && !$past) {
        q("UPDATE event_registrations SET status = 'cancelled' WHERE event_id = ? AND user_id = ?", [$id, $uid]);
        set_flash('success', 'Your registration has been cancelled.');
    }
    redirect('event.php?id=' . $id);
}

$count = $taken();
$left  = max(0, $ev['capacity'] - $count);
$fill  = $ev['capacity'] ? min(100, (int) round($count / $ev['capacity'] * 100)) : 0;
$going = q_all("SELECT u.id, u.full_name, u.avatar FROM event_registrations r JOIN users u ON u.id = r.user_id
                WHERE r.event_id = ? AND r.status IN ('registered','attended') ORDER BY r.registered_at LIMIT 6", [$id]);

$pageTitle = $ev['title'];
$navKey = 'events.php';
require __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div class="container">
        <a href="events.php" class="small" style="color:#cfeae5"><?= icon('arrow') ?> All events</a>
        <h1 style="margin-top:10px"><?= e($ev['title']) ?></h1>
        <div><span class="chip"><?= e($EVENT_TYPES[$ev['type']]) ?></span><span class="chip"><?= e($ev['category']) ?></span></div>
    </div>
</section>

<div class="container detail">
    <div class="card">
        <h2>About this <?= e(strtolower($EVENT_TYPES[$ev['type']])) ?></h2>
        <p><?= nl($ev['description']) ?></p>
        <?php if ($going): ?>
            <h3 style="margin-top:26px">Who is going</h3>
            <div class="row"><div class="faces"><?php foreach ($going as $g): ?><?= avatar($g) ?><?php endforeach; ?></div>
                <span class="muted small"><?= $count ?> member<?= $count === 1 ? '' : 's' ?> registered</span></div>
        <?php endif; ?>
    </div>

    <div class="card">
        <ul class="facts">
            <li><?= icon('calendar') ?><div><?= e(date('l, j F Y', strtotime($ev['starts_at']))) ?><small><?= e(date('g:i A', strtotime($ev['starts_at']))) ?> to <?= e(date('g:i A', strtotime($ev['ends_at']))) ?></small></div></li>
            <li><?= icon('pin') ?><div><?= e($ev['location']) ?></div></li>
            <li><?= icon('users') ?><div><?= $count ?> of <?= (int) $ev['capacity'] ?> places taken
                <div class="progress amber" style="margin-top:8px"><span data-w="<?= $fill ?>"></span></div></div></li>
        </ul>

        <div style="margin-top:18px">
        <?php if ($mine && $mine['status'] === 'attended'): ?>
            <div class="alert alert-info" style="margin:0"><?= icon('award') ?> You attended this session. Well done!</div>
        <?php elseif ($mine && $mine['status'] === 'missed'): ?>
            <div class="alert alert-error" style="margin:0">You were registered but not marked as present.</div>
        <?php elseif ($past): ?>
            <div class="alert alert-info" style="margin:0"><?= $isIn ? 'You were registered for this session.' : 'This session has finished.' ?></div>
        <?php elseif ($isIn): ?>
            <div class="alert alert-info" style="margin:0 0 12px"><?= icon('check') ?> You are registered for this session.</div>
            <form method="post" data-confirm="Cancel your registration?">
                <?= csrf_field() ?><input type="hidden" name="action" value="cancel">
                <button class="btn btn-danger btn-block" type="submit">Cancel registration</button>
            </form>
        <?php elseif ($left <= 0): ?>
            <div class="alert alert-error" style="margin:0">This event is fully booked.</div>
        <?php else: ?>
            <form method="post">
                <?= csrf_field() ?><input type="hidden" name="action" value="register">
                <button class="btn btn-block" type="submit">Register for free</button>
            </form>
        <?php endif; ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

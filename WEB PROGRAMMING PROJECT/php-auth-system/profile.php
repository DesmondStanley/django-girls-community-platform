<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$me = current_user();
$id = (int) ($_GET['id'] ?? $me['id']);
$member = q_one("SELECT * FROM users WHERE id = ? AND status = 'active'", [$id]);
if (!$member) {
    set_flash('error', 'That member could not be found.');
    redirect('members.php');
}
$isMe = $id === (int) $me['id'];

$attended  = (int) q_val("SELECT COUNT(*) FROM event_registrations WHERE user_id = ? AND status = 'attended'", [$id]);
$completed = (int) q_val('SELECT COUNT(*) FROM resource_progress WHERE user_id = ?', [$id]);
$threadsN  = (int) q_val('SELECT COUNT(*) FROM threads WHERE user_id = ?', [$id]);
$recent    = q_all('SELECT id, title, created_at FROM threads WHERE user_id = ? ORDER BY created_at DESC LIMIT 5', [$id]);

$pageTitle = $isMe ? 'My profile' : $member['full_name'];
$navKey = $isMe ? 'profile.php-me' : 'members.php';
require __DIR__ . '/includes/header.php';
?>
<section class="page-head" style="padding-bottom:70px"><div class="container"><h1><?= $isMe ? 'My profile' : 'Member profile' ?></h1></div></section>

<div class="container" style="margin-top:-100px">
    <div class="profile-hero">
        <?= avatar($member, 'xl') ?>
        <div class="grow">
            <h2 style="font-size:1.7rem;margin-bottom:6px"><?= e($member['full_name']) ?></h2>
            <div class="row" style="margin-bottom:10px">
                <?php if ($member['role'] === 'admin'): ?><span class="badge badge-brand"><?= icon('shield') ?> Administrator</span><?php endif; ?>
                <?php if ($member['is_mentor']): ?><span class="badge badge-warn"><?= icon('mentor') ?> Mentor</span><?php endif; ?>
                <span class="badge"><?= e(ucfirst($member['skill_level'])) ?></span>
                <?php if ($member['location']): ?><span class="muted small"><?= icon('pin') ?> <?= e($member['location']) ?></span><?php endif; ?>
            </div>
            <?= chips(interests_of($member)) ?>
        </div>
        <div>
            <?php if ($isMe): ?>
                <a class="btn" href="profile_edit.php"><?= icon('edit') ?> Edit profile</a>
            <?php elseif ($member['is_mentor']): ?>
                <a class="btn" href="mentors.php#mentor-<?= (int) $member['id'] ?>"><?= icon('mentor') ?> Ask for mentoring</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="two-col" style="margin-top:22px">
        <div class="stack">
            <div class="card">
                <h2>About</h2>
                <?php if (trim((string) $member['bio']) !== ''): ?>
                    <p><?= nl($member['bio']) ?></p>
                <?php else: ?>
                    <p class="muted"><?= $isMe ? 'Add a short bio so other members can get to know you.' : 'This member has not written a bio yet.' ?></p>
                    <?php if ($isMe): ?><a class="btn btn-outline btn-sm" href="profile_edit.php">Write your bio</a><?php endif; ?>
                <?php endif; ?>
            </div>
            <div class="card">
                <h2>Recent discussions</h2>
                <?php if ($recent): ?>
                    <ul class="mini-list">
                        <?php foreach ($recent as $t): ?>
                            <li><div style="flex:1"><a class="title" href="thread.php?id=<?= (int) $t['id'] ?>"><?= e($t['title']) ?></a></div>
                                <span class="muted small"><?= e(time_ago($t['created_at'])) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="muted">No discussions started yet.</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="card">
            <h2>Activity</h2>
            <ul class="facts">
                <li><?= icon('award') ?><div><strong><?= $attended ?></strong> session<?= $attended === 1 ? '' : 's' ?> attended</div></li>
                <li><?= icon('done') ?><div><strong><?= $completed ?></strong> lesson<?= $completed === 1 ? '' : 's' ?> completed</div></li>
                <li><?= icon('message') ?><div><strong><?= $threadsN ?></strong> discussion<?= $threadsN === 1 ? '' : 's' ?> started</div></li>
                <li><?= icon('calendar') ?><div>Member since <?= e(date('j F Y', strtotime($member['created_at']))) ?></div></li>
            </ul>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

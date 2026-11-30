<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$me  = current_user();
$uid = (int) $me['id'];
$tab = ($_GET['tab'] ?? '') === 'mine' ? 'mine' : 'find';

if (is_post()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'request') {
        $mentorId = (int) ($_POST['mentor_id'] ?? 0);
        $message  = trim($_POST['message'] ?? '');
        $mentor   = q_one("SELECT id FROM users WHERE id = ? AND is_mentor = 1 AND status = 'active'", [$mentorId]);
        if (!$mentor || $mentorId === $uid) {
            set_flash('error', 'That mentor is not available.');
        } elseif (mb_strlen($message) < 10 || mb_strlen($message) > 500) {
            set_flash('error', 'Please write a short message (10 to 500 characters) about what you would like help with.');
        } elseif (q_one("SELECT id FROM mentorships WHERE mentor_id = ? AND mentee_id = ? AND status IN ('pending','active')", [$mentorId, $uid])) {
            set_flash('error', 'You already have a request or an active mentorship with this mentor.');
        } else {
            q('INSERT INTO mentorships (mentor_id, mentee_id, message) VALUES (?, ?, ?)', [$mentorId, $uid, $message]);
            set_flash('success', 'Your request has been sent. You will see the answer under My mentoring.');
            redirect('mentors.php?tab=mine');
        }
        redirect('mentors.php');
    }

    $m = q_one('SELECT * FROM mentorships WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    if ($m && $action === 'respond' && (int) $m['mentor_id'] === $uid && $m['status'] === 'pending') {
        $accept = ($_POST['decision'] ?? '') === 'accept';
        q('UPDATE mentorships SET status = ? WHERE id = ?', [$accept ? 'active' : 'declined', $m['id']]);
        set_flash('success', $accept ? 'Mentorship accepted. Say hello to your mentee in the forum!' : 'Request declined.');
    } elseif ($m && $action === 'end' && in_array($uid, [(int) $m['mentor_id'], (int) $m['mentee_id']], true) && in_array($m['status'], ['pending', 'active'], true)) {
        q("UPDATE mentorships SET status = 'ended' WHERE id = ?", [$m['id']]);
        set_flash('success', 'The mentorship has ended.');
    }
    redirect('mentors.php?tab=mine');
}

$mentors = q_all("SELECT u.id, u.full_name, u.avatar, u.bio, u.location, u.skill_level, u.interests,
                         (SELECT COUNT(*) FROM mentorships m WHERE m.mentor_id = u.id AND m.status = 'active') AS mentees,
                         (SELECT status FROM mentorships m WHERE m.mentor_id = u.id AND m.mentee_id = ? AND m.status IN ('pending','active') LIMIT 1) AS relation
                  FROM users u WHERE u.is_mentor = 1 AND u.status = 'active' AND u.id <> ? ORDER BY u.full_name", [$uid, $uid]);

$asMentee = q_all('SELECT m.*, u.full_name, u.avatar FROM mentorships m JOIN users u ON u.id = m.mentor_id WHERE m.mentee_id = ? ORDER BY m.created_at DESC', [$uid]);
$asMentor = $me['is_mentor']
    ? q_all("SELECT m.*, u.full_name, u.avatar FROM mentorships m JOIN users u ON u.id = m.mentee_id WHERE m.mentor_id = ? ORDER BY FIELD(m.status, 'pending', 'active', 'declined', 'ended'), m.created_at DESC", [$uid])
    : [];
$pending = count(array_filter($asMentor, fn($m) => $m['status'] === 'pending'));

$statusBadge = ['pending' => 'badge-warn', 'active' => 'badge-ok', 'declined' => 'badge-danger', 'ended' => ''];

$pageTitle = 'Mentors';
require __DIR__ . '/includes/header.php';
page_head('Mentors', 'Learn faster with one-to-one guidance from experienced members.');
?>
<div class="container">
    <div class="toolbar">
        <div class="tabs">
            <a href="mentors.php" class="<?= $tab === 'find' ? 'active' : '' ?>">Find a mentor</a>
            <a href="mentors.php?tab=mine" class="<?= $tab === 'mine' ? 'active' : '' ?>">My mentoring<?= $pending ? ' (' . $pending . ' new)' : '' ?></a>
        </div>
    </div>

<?php if ($tab === 'find'): ?>
    <?php if ($mentors): ?>
    <div class="grid">
        <?php foreach ($mentors as $m): ?>
            <article class="card" id="mentor-<?= (int) $m['id'] ?>">
                <div class="row" style="flex-wrap:nowrap">
                    <?= avatar($m) ?>
                    <div><h3 style="margin:0"><a href="profile.php?id=<?= (int) $m['id'] ?>" style="color:var(--ink);text-decoration:none"><?= e($m['full_name']) ?></a></h3>
                        <div class="muted small"><?= $m['location'] ? e($m['location']) . ' &middot; ' : '' ?><?= (int) $m['mentees'] ?> active mentee<?= (int) $m['mentees'] === 1 ? '' : 's' ?></div></div>
                </div>
                <p class="muted" style="margin:12px 0"><?= e(excerpt((string) $m['bio'], 130) ?: 'Happy to help new members get started.') ?></p>
                <div><?= chips(array_slice(interests_of($m), 0, 4)) ?></div>
                <?php if ($m['relation'] === 'active'): ?>
                    <span class="badge badge-ok"><?= icon('check') ?> Your mentor</span>
                <?php elseif ($m['relation'] === 'pending'): ?>
                    <span class="badge badge-warn">Request sent</span>
                <?php else: ?>
                    <details style="margin-top:6px">
                        <summary class="btn btn-sm" style="list-style:none;display:inline-flex">Ask for mentoring</summary>
                        <form method="post" action="mentors.php" style="margin-top:10px">
                            <?= csrf_field() ?><input type="hidden" name="action" value="request"><input type="hidden" name="mentor_id" value="<?= (int) $m['id'] ?>">
                            <textarea name="message" minlength="10" maxlength="500" aria-label="Message to <?= e($m['full_name']) ?>" placeholder="Introduce yourself and say what you would like help with." required style="min-height:90px"></textarea>
                            <button class="btn btn-sm" style="margin-top:8px" type="submit">Send request</button>
                        </form>
                    </details>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
        <div class="card"><?= empty_state('mentor', 'No mentors yet', 'Experienced members can turn on mentoring from Edit profile.', '<a class="btn btn-sm" href="profile_edit.php">Become a mentor</a>') ?></div>
    <?php endif; ?>

<?php else: ?>
    <div class="two-col even">
        <div class="card">
            <h2>My mentors</h2>
            <?php if ($asMentee): ?>
                <ul class="mini-list">
                    <?php foreach ($asMentee as $m): ?>
                        <li>
                            <?= avatar($m) ?>
                            <div style="flex:1"><a class="title" href="profile.php?id=<?= (int) $m['mentor_id'] ?>"><?= e($m['full_name']) ?></a>
                                <div class="muted small"><?= e(excerpt($m['message'], 70)) ?></div></div>
                            <span class="badge <?= $statusBadge[$m['status']] ?>"><?= e(ucfirst($m['status'])) ?></span>
                            <?php if (in_array($m['status'], ['pending', 'active'], true)): ?>
                                <form method="post" class="inline-form" data-confirm="<?= $m['status'] === 'pending' ? 'Withdraw this request?' : 'End this mentorship?' ?>">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="end"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                    <button class="icon-btn danger" type="submit" aria-label="End"><?= icon('x') ?></button>
                                </form>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <?= empty_state('mentor', 'No requests yet', 'Browse the mentors and send your first request.', '<a class="btn btn-sm" href="mentors.php">Find a mentor</a>') ?>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>My mentees</h2>
            <?php if (!$me['is_mentor']): ?>
                <?= empty_state('users', 'Mentoring is off', 'Turn on mentoring in your profile to receive requests.', '<a class="btn btn-sm" href="profile_edit.php">Edit profile</a>') ?>
            <?php elseif ($asMentor): ?>
                <ul class="mini-list">
                    <?php foreach ($asMentor as $m): ?>
                        <li style="align-items:flex-start">
                            <?= avatar($m) ?>
                            <div style="flex:1"><a class="title" href="profile.php?id=<?= (int) $m['mentee_id'] ?>"><?= e($m['full_name']) ?></a>
                                <div class="muted small"><?= e($m['message']) ?></div>
                                <?php if ($m['status'] === 'pending'): ?>
                                    <form method="post" class="row" style="margin-top:8px">
                                        <?= csrf_field() ?><input type="hidden" name="action" value="respond"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                        <button class="btn btn-sm" name="decision" value="accept" type="submit">Accept</button>
                                        <button class="btn btn-outline btn-sm" name="decision" value="decline" type="submit">Decline</button>
                                    </form>
                                <?php endif; ?></div>
                            <?php if ($m['status'] !== 'pending'): ?><span class="badge <?= $statusBadge[$m['status']] ?>"><?= e(ucfirst($m['status'])) ?></span><?php endif; ?>
                            <?php if ($m['status'] === 'active'): ?>
                                <form method="post" class="inline-form" data-confirm="End this mentorship?">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="end"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                    <button class="icon-btn danger" type="submit" aria-label="End mentorship"><?= icon('x') ?></button>
                                </form>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <?= empty_state('users', 'No requests yet', 'When a member asks for your guidance it will appear here.') ?>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

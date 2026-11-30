<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$me  = current_user();
$uid = (int) $me['id'];

$hour     = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', $me['full_name'])[0];
$interests = interests_of($me);

// ----- Numbers for the top cards -----
$upcomingCount = (int) q_val("SELECT COUNT(*) FROM event_registrations r JOIN events e ON e.id = r.event_id
                              WHERE r.user_id = ? AND r.status = 'registered' AND e.starts_at >= NOW()", [$uid]);
$attended      = (int) q_val("SELECT COUNT(*) FROM event_registrations WHERE user_id = ? AND status = 'attended'", [$uid]);
$done          = (int) q_val('SELECT COUNT(*) FROM resource_progress WHERE user_id = ?', [$uid]);
$totalRes      = (int) q_val('SELECT COUNT(*) FROM resources');
$percent       = $totalRes ? (int) round($done / $totalRes * 100) : 0;

// ----- Training progress by topic (the member's interests first) -----
$progress = q_all('SELECT r.category, COUNT(*) AS total, SUM(p.user_id IS NOT NULL) AS done
                   FROM resources r LEFT JOIN resource_progress p ON p.resource_id = r.id AND p.user_id = ?
                   GROUP BY r.category ORDER BY r.category', [$uid]);
if ($interests) {
    $mine = array_filter($progress, fn($p) => in_array($p['category'], $interests, true));
    if ($mine) { $progress = array_values($mine); }
}

// ----- Resources picked for this member -----
$params = [$uid];
$where  = 'p.user_id IS NULL';
if ($interests) {
    $where .= ' AND r.category IN (' . implode(',', array_fill(0, count($interests), '?')) . ')';
    $params = array_merge($params, $interests);
}
$sql = "SELECT r.* FROM resources r LEFT JOIN resource_progress p ON p.resource_id = r.id AND p.user_id = ?
        WHERE $where ORDER BY FIELD(r.level, 'beginner', 'intermediate', 'advanced'), r.id LIMIT 4";
$recommended = q_all($sql, $params);
if (!$recommended && $interests) {
    $recommended = q_all("SELECT r.* FROM resources r LEFT JOIN resource_progress p ON p.resource_id = r.id AND p.user_id = ?
                          WHERE p.user_id IS NULL ORDER BY r.id LIMIT 4", [$uid]);
}

// ----- Upcoming events, with topics the member likes first -----
$events = q_all("SELECT e.*, (SELECT status FROM event_registrations x WHERE x.event_id = e.id AND x.user_id = ?) AS my_status
                 FROM events e WHERE e.starts_at >= NOW() ORDER BY e.starts_at LIMIT 8", [$uid]);
usort($events, function ($a, $b) use ($interests) {
    $sa = in_array($a['category'], $interests, true) ? 0 : 1;
    $sb = in_array($b['category'], $interests, true) ? 0 : 1;
    return $sa <=> $sb ?: strcmp($a['starts_at'], $b['starts_at']);
});
$events = array_slice($events, 0, 4);

// ----- Community and mentoring -----
$threads = q_all('SELECT t.id, t.title, t.category, u.full_name,
                         (SELECT COUNT(*) FROM posts p WHERE p.thread_id = t.id) AS replies,
                         COALESCE((SELECT MAX(created_at) FROM posts p WHERE p.thread_id = t.id), t.created_at) AS last_activity
                  FROM threads t JOIN users u ON u.id = t.user_id ORDER BY last_activity DESC LIMIT 4');
$mentor   = q_one("SELECT u.id, u.full_name, u.avatar FROM mentorships m JOIN users u ON u.id = m.mentor_id
                   WHERE m.mentee_id = ? AND m.status = 'active' LIMIT 1", [$uid]);
$requests = $me['is_mentor'] ? (int) q_val("SELECT COUNT(*) FROM mentorships WHERE mentor_id = ? AND status = 'pending'", [$uid]) : 0;

$previous  = $_SESSION['previous_login'] ?? null;
$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>

<section class="dash-hero">
    <div class="container dash-hero-inner">
        <?= avatar($me, 'lg') ?>
        <div class="grow">
            <h1><?= e($greeting) ?>, <?= e($firstName) ?></h1>
            <p><?= $previous ? 'Last visit: ' . e(date('j F, g:i A', strtotime($previous))) : 'This is your first visit. Welcome aboard!' ?></p>
        </div>
        <div class="row">
            <a class="btn btn-accent" href="events.php"><?= icon('calendar') ?> Find an event</a>
            <a class="btn btn-light" href="resources.php"><?= icon('book') ?> Keep learning</a>
        </div>
    </div>
</section>

<div class="container dash-stats">
    <div class="grid-4">
        <div class="card stat"><div class="icon-badge"><?= icon('calendar') ?></div><div><strong><?= $upcomingCount ?></strong><span>Upcoming events</span></div></div>
        <div class="card stat"><div class="icon-badge"><?= icon('award') ?></div><div><strong><?= $attended ?></strong><span>Sessions attended</span></div></div>
        <div class="card stat"><div class="icon-badge"><?= icon('done') ?></div><div><strong><?= $done ?></strong><span>Lessons completed</span></div></div>
        <div class="card stat"><div class="icon-badge"><?= icon('trending') ?></div><div><strong><?= $percent ?>%</strong><span>Overall progress</span></div></div>
    </div>
</div>

<div class="container">
    <?php if (!$interests): ?>
        <div class="nudge">
            <div class="icon-badge"><?= icon('heart') ?></div>
            <div class="grow"><strong>Make this dashboard yours</strong><p class="muted">Choose your interests and we will show the events and lessons that match them.</p></div>
            <a class="btn btn-sm" href="profile_edit.php">Choose interests</a>
        </div>
    <?php endif; ?>

    <?php if ($requests): ?>
        <div class="nudge">
            <div class="icon-badge"><?= icon('mentor') ?></div>
            <div class="grow"><strong><?= $requests ?> mentorship request<?= $requests === 1 ? '' : 's' ?> waiting</strong><p class="muted">Members would like your guidance.</p></div>
            <a class="btn btn-sm" href="mentors.php?tab=mine">Review requests</a>
        </div>
    <?php endif; ?>

    <div class="two-col">
        <div class="stack">
            <div class="card">
                <div class="card-head"><h2>Your training progress</h2><a href="resources.php" class="small">Open library</a></div>
                <?php if ($progress): foreach ($progress as $p):
                    $pc = $p['total'] ? (int) round($p['done'] / $p['total'] * 100) : 0; ?>
                    <div class="meter-row">
                        <div class="row spread"><span><?= e($p['category']) ?></span><span class="muted"><?= (int) $p['done'] ?> of <?= (int) $p['total'] ?></span></div>
                        <div class="progress"><span data-w="<?= $pc ?>"></span></div>
                    </div>
                <?php endforeach; else: ?>
                    <?= empty_state('book', 'No lessons yet', 'Lessons will appear here when they are added to the library.') ?>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-head"><h2><?= $interests ? 'Picked for you' : 'Start learning' ?></h2><a href="resources.php" class="small">See all</a></div>
                <?php if ($recommended): ?>
                    <ul class="mini-list">
                        <?php foreach ($recommended as $r): ?>
                            <li>
                                <div class="icon-badge"><?= icon('book') ?></div>
                                <div class="grow" style="flex:1">
                                    <a class="title" href="<?= e($r['url']) ?>" target="_blank" rel="noopener"><?= e($r['title']) ?></a>
                                    <div class="muted small"><?= e($r['category']) ?> &middot; <?= e(ucfirst($r['level'])) ?></div>
                                </div>
                                <a class="icon-btn" href="<?= e($r['url']) ?>" target="_blank" rel="noopener" aria-label="Open <?= e($r['title']) ?>"><?= icon('link') ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <?= empty_state('done', 'You are all caught up', 'You have completed every lesson in the library. New ones are added regularly.') ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="stack">
            <div class="card">
                <div class="card-head"><h2>Upcoming events</h2><a href="events.php" class="small">See all</a></div>
                <?php if ($events): ?>
                    <ul class="mini-list">
                        <?php foreach ($events as $ev): ?>
                            <li>
                                <div class="date-block"><b><?= e(date('j', strtotime($ev['starts_at']))) ?></b><span><?= e(date('M', strtotime($ev['starts_at']))) ?></span></div>
                                <div style="flex:1">
                                    <a class="title" href="event.php?id=<?= (int) $ev['id'] ?>"><?= e($ev['title']) ?></a>
                                    <div class="muted small"><?= e(date('g:i A', strtotime($ev['starts_at']))) ?> &middot; <?= e($ev['category']) ?></div>
                                </div>
                                <?php if ($ev['my_status'] === 'registered' || $ev['my_status'] === 'attended'): ?><span class="badge badge-ok">Registered</span><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <?= empty_state('calendar', 'Nothing scheduled', 'New events and workshops will show up here.') ?>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2>Your mentor</h2>
                <?php if ($mentor): ?>
                    <div class="row">
                        <?= avatar($mentor) ?>
                        <div><strong><?= e($mentor['full_name']) ?></strong><div class="muted small">Your active mentor</div></div>
                        <a class="btn btn-outline btn-sm" style="margin-left:auto" href="profile.php?id=<?= (int) $mentor['id'] ?>">View</a>
                    </div>
                <?php else: ?>
                    <p class="muted">Get one-to-one guidance from an experienced developer.</p>
                    <a class="btn btn-outline btn-sm" href="mentors.php">Find a mentor</a>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-head"><h2>Community</h2><a href="community.php" class="small">Open forum</a></div>
                <?php if ($threads): ?>
                    <ul class="mini-list">
                        <?php foreach ($threads as $t): ?>
                            <li>
                                <div style="flex:1;min-width:0">
                                    <a class="title" href="thread.php?id=<?= (int) $t['id'] ?>"><?= e($t['title']) ?></a>
                                    <div class="muted small"><?= e($t['full_name']) ?> &middot; <?= e(time_ago($t['last_activity'])) ?></div>
                                </div>
                                <span class="badge"><?= (int) $t['replies'] ?> repl<?= (int) $t['replies'] === 1 ? 'y' : 'ies' ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <?= empty_state('message', 'No discussions yet', 'Start the first conversation.') ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

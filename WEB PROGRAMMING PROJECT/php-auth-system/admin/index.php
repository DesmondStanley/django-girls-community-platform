<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$n = fn(string $sql) => (int) q_val($sql);

$members     = $n("SELECT COUNT(*) FROM users WHERE status = 'active'");
$newMonth    = $n('SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)');
$activeMonth = $n('SELECT COUNT(*) FROM users WHERE last_login >= DATE_SUB(NOW(), INTERVAL 30 DAY)');
$upcoming    = $n('SELECT COUNT(*) FROM events WHERE starts_at >= NOW()');
$regs        = $n("SELECT COUNT(*) FROM event_registrations WHERE status <> 'cancelled'");
$attended    = $n("SELECT COUNT(*) FROM event_registrations WHERE status = 'attended'");
$missed      = $n("SELECT COUNT(*) FROM event_registrations WHERE status = 'missed'");
$attendRate  = ($attended + $missed) ? (int) round($attended / ($attended + $missed) * 100) : 0;
$threads     = $n('SELECT COUNT(*) FROM threads');
$posts       = $n('SELECT COUNT(*) FROM posts');
$completions = $n('SELECT COUNT(*) FROM resource_progress');
$mentorships = $n("SELECT COUNT(*) FROM mentorships WHERE status = 'active'");
$engaged     = $n('SELECT COUNT(DISTINCT user_id) FROM (SELECT user_id FROM event_registrations UNION SELECT user_id FROM resource_progress
                   UNION SELECT user_id FROM threads UNION SELECT user_id FROM posts) x');
$engagedPct  = $members ? (int) round($engaged / $members * 100) : 0;

// Sign-ups for the last six months
$rows = q_all("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS c FROM users
               WHERE created_at >= DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-01'), INTERVAL 5 MONTH) GROUP BY ym");
$byMonth = array_column($rows, 'c', 'ym');
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("first day of -$i month"));
    $months[] = ['label' => date('M', strtotime($key . '-01')), 'count' => (int) ($byMonth[$key] ?? 0)];
}
$maxMonth = max(1, max(array_column($months, 'count')));

$topEvents = q_all("SELECT e.title, COUNT(r.id) AS c FROM events e LEFT JOIN event_registrations r ON r.event_id = e.id AND r.status <> 'cancelled'
                    GROUP BY e.id ORDER BY c DESC, e.starts_at DESC LIMIT 5");
$topRes = q_all('SELECT r.title, COUNT(p.user_id) AS c FROM resources r LEFT JOIN resource_progress p ON p.resource_id = r.id
                 GROUP BY r.id ORDER BY c DESC, r.title LIMIT 5');
$interestCount = array_fill_keys($INTERESTS, 0);
foreach (q_all("SELECT interests FROM users WHERE interests <> ''") as $row) {
    foreach (explode(',', $row['interests']) as $i) {
        if (isset($interestCount[$i])) { $interestCount[$i]++; }
    }
}
arsort($interestCount);
$maxInterest = max(1, max($interestCount));

$pageTitle = 'Admin overview';
$navKey = 'admin';
require __DIR__ . '/../includes/header.php';
page_head('Admin panel', 'Reports and analytics on member engagement and participation.',
    '<a class="btn btn-light btn-sm" href="export.php?type=members">' . icon('download') . ' Members CSV</a>'
  . '<a class="btn btn-light btn-sm" href="export.php?type=registrations">' . icon('download') . ' Registrations CSV</a>'
  . '<a class="btn btn-light btn-sm" href="export.php?type=engagement">' . icon('download') . ' Engagement CSV</a>');
admin_tabs('index');
?>
<div class="container">
    <div class="grid-4">
        <div class="card stat"><div class="icon-badge"><?= icon('users') ?></div><div><strong><?= $members ?></strong><span>Active members</span></div></div>
        <div class="card stat"><div class="icon-badge"><?= icon('plus') ?></div><div><strong><?= $newMonth ?></strong><span>New in 30 days</span></div></div>
        <div class="card stat"><div class="icon-badge"><?= icon('trending') ?></div><div><strong><?= $activeMonth ?></strong><span>Logged in, 30 days</span></div></div>
        <div class="card stat"><div class="icon-badge"><?= icon('heart') ?></div><div><strong><?= $engagedPct ?>%</strong><span>Engaged members</span></div></div>
        <div class="card stat"><div class="icon-badge"><?= icon('calendar') ?></div><div><strong><?= $regs ?></strong><span>Event sign-ups (<?= $upcoming ?> upcoming)</span></div></div>
        <div class="card stat"><div class="icon-badge"><?= icon('award') ?></div><div><strong><?= $attendRate ?>%</strong><span>Attendance rate</span></div></div>
        <div class="card stat"><div class="icon-badge"><?= icon('message') ?></div><div><strong><?= $threads + $posts ?></strong><span>Forum posts</span></div></div>
        <div class="card stat"><div class="icon-badge"><?= icon('mentor') ?></div><div><strong><?= $mentorships ?></strong><span>Active mentorships</span></div></div>
    </div>

    <div class="two-col" style="margin-top:22px">
        <div class="card">
            <h2>New members per month</h2>
            <div class="bars" role="img" aria-label="Sign-ups for the last six months">
                <?php foreach ($months as $m): ?>
                    <div class="bar"><?= $m['count'] ?><i style="height:<?= (int) round($m['count'] / $maxMonth * 100) ?>%"></i><span><?= e($m['label']) ?></span></div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card">
            <h2>Learning activity</h2>
            <ul class="facts">
                <li><?= icon('done') ?><div><strong><?= $completions ?></strong> lessons completed in total</div></li>
                <li><?= icon('message') ?><div><strong><?= $threads ?></strong> discussions and <strong><?= $posts ?></strong> replies</div></li>
                <li><?= icon('award') ?><div><strong><?= $attended ?></strong> attended, <strong><?= $missed ?></strong> missed</div></li>
            </ul>
        </div>
    </div>

    <div class="grid-3" style="margin-top:22px">
        <div class="card"><h3>Most popular events</h3>
            <ul class="rank"><?php $max = max(1, (int) ($topEvents[0]['c'] ?? 1)); foreach ($topEvents as $t): ?>
                <li><span><?= e($t['title']) ?></span><strong><?= (int) $t['c'] ?></strong><div class="progress amber"><span data-w="<?= (int) round($t['c'] / $max * 100) ?>"></span></div></li>
            <?php endforeach; ?></ul></div>
        <div class="card"><h3>Most completed lessons</h3>
            <ul class="rank"><?php $max = max(1, (int) ($topRes[0]['c'] ?? 1)); foreach ($topRes as $t): ?>
                <li><span><?= e($t['title']) ?></span><strong><?= (int) $t['c'] ?></strong><div class="progress"><span data-w="<?= (int) round($t['c'] / $max * 100) ?>"></span></div></li>
            <?php endforeach; ?></ul></div>
        <div class="card"><h3>Member interests</h3>
            <ul class="rank"><?php foreach ($interestCount as $label => $c): ?>
                <li><span><?= e($label) ?></span><strong><?= $c ?></strong><div class="progress"><span data-w="<?= (int) round($c / $maxInterest * 100) ?>"></span></div></li>
            <?php endforeach; ?></ul></div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$uid = (int) current_user()['id'];

function progress_numbers(int $uid): array
{
    $total = (int) q_val('SELECT COUNT(*) FROM resources');
    $done  = (int) q_val('SELECT COUNT(*) FROM resource_progress WHERE user_id = ?', [$uid]);
    return ['total' => $total, 'completed' => $done, 'percent' => $total ? (int) round($done / $total * 100) : 0];
}

// Mark or unmark a resource as completed.
if (is_post()) {
    $rid = (int) ($_POST['resource_id'] ?? 0);
    $done = false;
    if (q_one('SELECT id FROM resources WHERE id = ?', [$rid])) {
        if (q_one('SELECT 1 FROM resource_progress WHERE user_id = ? AND resource_id = ?', [$uid, $rid])) {
            q('DELETE FROM resource_progress WHERE user_id = ? AND resource_id = ?', [$uid, $rid]);
        } else {
            q('INSERT INTO resource_progress (user_id, resource_id) VALUES (?, ?)', [$uid, $rid]);
            $done = true;
        }
    }
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
        header('Content-Type: application/json');
        echo json_encode(['done' => $done] + progress_numbers($uid));
        exit;
    }
    set_flash('success', $done ? 'Nice work. Marked as completed.' : 'Removed from completed.');
    redirect('resources.php' . (($_SERVER['QUERY_STRING'] ?? '') ? '?' . ($_SERVER['QUERY_STRING'] ?? '') : ''));
}

$cat   = in_array($_GET['category'] ?? '', $INTERESTS, true) ? $_GET['category'] : '';
$level = array_key_exists($_GET['level'] ?? '', $LEVELS) ? $_GET['level'] : '';
$show  = in_array($_GET['show'] ?? '', ['todo', 'done'], true) ? $_GET['show'] : '';

$where = []; $params = [$uid];
if ($cat !== '')   { $where[] = 'r.category = ?'; $params[] = $cat; }
if ($level !== '') { $where[] = 'r.level = ?';    $params[] = $level; }
if ($show === 'done') { $where[] = 'p.user_id IS NOT NULL'; }
if ($show === 'todo') { $where[] = 'p.user_id IS NULL'; }

$resources = q_all('SELECT r.*, p.user_id IS NOT NULL AS is_done FROM resources r
                    LEFT JOIN resource_progress p ON p.resource_id = r.id AND p.user_id = ?'
                    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
                    . " ORDER BY FIELD(r.level, 'beginner', 'intermediate', 'advanced'), r.title", $params);
$tot = progress_numbers($uid);

function res_url(array $over): string
{
    $q = array_filter(array_merge(['category' => $_GET['category'] ?? '', 'level' => $_GET['level'] ?? '', 'show' => $_GET['show'] ?? ''], $over));
    return 'resources.php' . ($q ? '?' . http_build_query($q) : '');
}

$pageTitle = 'Learning library';
$navKey = 'resources.php';
require __DIR__ . '/includes/header.php';
page_head('Learning library', 'Tutorials and guides picked by our mentors. Tick them off as you go.');
?>
<div class="container">
    <div class="card" style="margin-bottom:22px">
        <div class="row spread" style="margin-bottom:10px"><strong>Your overall progress</strong>
            <span class="muted small" data-total-text><?= $tot['completed'] ?> of <?= $tot['total'] ?> completed (<?= $tot['percent'] ?>%)</span></div>
        <div class="progress"><span data-total-bar style="width:<?= $tot['percent'] ?>%"></span></div>
    </div>

    <div class="toolbar">
        <div class="search"><?= icon('search') ?><input type="search" placeholder="Search lessons" aria-label="Search lessons" data-live-search></div>
        <div class="tabs">
            <a href="<?= e(res_url(['show' => ''])) ?>" class="<?= $show === '' ? 'active' : '' ?>">All</a>
            <a href="<?= e(res_url(['show' => 'todo'])) ?>" class="<?= $show === 'todo' ? 'active' : '' ?>">To do</a>
            <a href="<?= e(res_url(['show' => 'done'])) ?>" class="<?= $show === 'done' ? 'active' : '' ?>">Completed</a>
        </div>
        <form method="get" class="row">
            <input type="hidden" name="show" value="<?= e($show) ?>">
            <select name="category" style="width:auto" aria-label="Topic" data-autosubmit>
                <option value="">All topics</option>
                <?php foreach ($INTERESTS as $t): ?><option value="<?= e($t) ?>" <?= $cat === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
            </select>
            <select name="level" style="width:auto" aria-label="Level" data-autosubmit>
                <option value="">All levels</option>
                <?php foreach ($LEVELS as $k => $l): ?><option value="<?= e($k) ?>" <?= $level === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
            </select>
        </form>
    </div>

    <div class="grid">
        <?php foreach ($resources as $r): ?>
            <article class="card res-card <?= $r['is_done'] ? 'done' : '' ?>" data-search="<?= e(mb_strtolower($r['title'] . ' ' . $r['description'] . ' ' . $r['category'])) ?>">
                <div class="event-top">
                    <div class="icon-badge"><?= icon($r['type'] === 'tool' ? 'link' : 'book') ?></div>
                    <div><h3><?= e($r['title']) ?></h3>
                        <span class="chip"><?= e($r['category']) ?></span><span class="chip"><?= e($LEVELS[$r['level']]) ?></span><span class="chip"><?= e($RESOURCE_TYPES[$r['type']]) ?></span></div>
                </div>
                <p class="muted" style="margin:0"><?= e($r['description']) ?></p>
                <div class="actions">
                    <a class="btn btn-sm" href="<?= e($r['url']) ?>" target="_blank" rel="noopener"><?= icon('link') ?> Open</a>
                    <form method="post" class="inline-form" data-progress-form action="resources.php">
                        <?= csrf_field() ?><input type="hidden" name="resource_id" value="<?= (int) $r['id'] ?>">
                        <button type="submit" class="btn btn-outline btn-sm btn-done <?= $r['is_done'] ? 'on' : '' ?>"
                                data-on="<?= e(icon('check')) ?> Completed" data-off="<?= e(icon('done')) ?> Mark complete"><?= $r['is_done'] ? icon('check') . ' Completed' : icon('done') . ' Mark complete' ?></button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <div data-no-results class="<?= $resources ? 'hidden' : '' ?>"><?= empty_state('book', 'No lessons match', 'Try another topic or level.') ?></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

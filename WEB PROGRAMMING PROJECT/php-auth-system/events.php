<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$uid  = (int) current_user()['id'];
$view = in_array($_GET['view'] ?? '', ['past', 'mine'], true) ? $_GET['view'] : 'upcoming';
$type = array_key_exists($_GET['type'] ?? '', $EVENT_TYPES) ? $_GET['type'] : '';

$where  = [];
$params = [$uid];
if ($view === 'upcoming') { $where[] = 'e.starts_at >= NOW()'; $order = 'e.starts_at ASC'; }
if ($view === 'past')     { $where[] = 'e.starts_at < NOW()';  $order = 'e.starts_at DESC'; }
if ($view === 'mine')     { $where[] = "r.status IS NOT NULL AND r.status <> 'cancelled'"; $order = 'e.starts_at DESC'; }
if ($type !== '')         { $where[] = 'e.type = ?'; $params[] = $type; }

$events = q_all("SELECT e.*, r.status AS my_status,
                        (SELECT COUNT(*) FROM event_registrations x WHERE x.event_id = e.id AND x.status IN ('registered','attended')) AS taken
                 FROM events e LEFT JOIN event_registrations r ON r.event_id = e.id AND r.user_id = ?
                 WHERE " . implode(' AND ', $where) . " ORDER BY $order", $params);

function events_url(string $view, string $type): string
{
    return 'events.php?' . http_build_query(array_filter(['view' => $view === 'upcoming' ? '' : $view, 'type' => $type]));
}

$pageTitle = 'Events';
require __DIR__ . '/includes/header.php';
page_head('Events and workshops', 'Join a session, learn something new and meet other members.');
?>
<div class="container">
    <div class="toolbar spread">
        <div class="tabs" role="tablist">
            <a href="<?= e(events_url('upcoming', $type)) ?>" class="<?= $view === 'upcoming' ? 'active' : '' ?>">Upcoming</a>
            <a href="<?= e(events_url('mine', $type)) ?>" class="<?= $view === 'mine' ? 'active' : '' ?>">My events</a>
            <a href="<?= e(events_url('past', $type)) ?>" class="<?= $view === 'past' ? 'active' : '' ?>">Past</a>
        </div>
        <div class="tabs">
            <a href="<?= e(events_url($view, '')) ?>" class="<?= $type === '' ? 'active' : '' ?>">All types</a>
            <?php foreach ($EVENT_TYPES as $k => $label): ?>
                <a href="<?= e(events_url($view, $k)) ?>" class="<?= $type === $k ? 'active' : '' ?>"><?= e($label) ?>s</a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($events): ?>
    <div class="grid">
        <?php foreach ($events as $ev):
            $left = max(0, $ev['capacity'] - $ev['taken']);
            $fill = $ev['capacity'] ? min(100, (int) round($ev['taken'] / $ev['capacity'] * 100)) : 0;
            $past = strtotime($ev['starts_at']) < time(); ?>
            <article class="card event-card">
                <div class="event-top">
                    <div class="date-block"><b><?= e(date('j', strtotime($ev['starts_at']))) ?></b><span><?= e(date('M', strtotime($ev['starts_at']))) ?></span></div>
                    <div>
                        <h3><a href="event.php?id=<?= (int) $ev['id'] ?>"><?= e($ev['title']) ?></a></h3>
                        <span class="chip"><?= e($EVENT_TYPES[$ev['type']]) ?></span><span class="chip"><?= e($ev['category']) ?></span>
                    </div>
                </div>
                <div class="event-meta">
                    <div><?= icon('clock') ?> <?= e(date('D, g:i A', strtotime($ev['starts_at']))) ?> to <?= e(date('g:i A', strtotime($ev['ends_at']))) ?></div>
                    <div><?= icon('pin') ?> <?= e($ev['location']) ?></div>
                </div>
                <div class="event-foot">
                    <div class="progress amber" aria-hidden="true"><span data-w="<?= $fill ?>"></span></div>
                    <div class="row spread small" style="margin-top:8px">
                        <span class="muted"><?= $left > 0 ? $left . ' spot' . ($left === 1 ? '' : 's') . ' left' : 'Fully booked' ?></span>
                        <?php if ($ev['my_status'] === 'attended'): ?><span class="badge badge-ok"><?= icon('check') ?> Attended</span>
                        <?php elseif ($ev['my_status'] === 'missed'): ?><span class="badge badge-danger">Missed</span>
                        <?php elseif ($ev['my_status'] === 'registered'): ?><span class="badge badge-ok"><?= icon('check') ?> Registered</span>
                        <?php elseif (!$past): ?><a class="btn btn-sm" href="event.php?id=<?= (int) $ev['id'] ?>"><?= $left > 0 ? 'Register' : 'Details' ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
        <div class="card"><?= empty_state('calendar',
            $view === 'mine' ? 'You have not registered yet' : 'No events here',
            $view === 'mine' ? 'Find a workshop that interests you and register in one click.' : 'Check back soon, or try another filter.',
            $view === 'mine' ? '<a class="btn btn-sm" href="events.php">Browse upcoming events</a>' : '') ?></div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

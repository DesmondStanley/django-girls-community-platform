<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$me = current_user();
$errors = [];
$editId = (int) ($_GET['edit'] ?? 0);
$ev = $editId ? q_one('SELECT * FROM events WHERE id = ?', [$editId]) : null;
$form = $ev ?: ['title' => '', 'type' => 'workshop', 'category' => $INTERESTS[0], 'description' => '', 'location' => '',
                'starts_at' => date('Y-m-d 10:00:00', strtotime('+7 days')), 'ends_at' => date('Y-m-d 13:00:00', strtotime('+7 days')), 'capacity' => 30];

if (is_post()) {
    if (($_POST['action'] ?? '') === 'delete') {
        q('DELETE FROM events WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
        set_flash('success', 'Event deleted.');
        redirect('events.php');
    }

    $form = [
        'title'       => trim($_POST['title'] ?? ''),
        'type'        => $_POST['type'] ?? '',
        'category'    => $_POST['category'] ?? '',
        'description' => trim($_POST['description'] ?? ''),
        'location'    => trim($_POST['location'] ?? ''),
        'starts_at'   => str_replace('T', ' ', $_POST['starts_at'] ?? ''),
        'ends_at'     => str_replace('T', ' ', $_POST['ends_at'] ?? ''),
        'capacity'    => (int) ($_POST['capacity'] ?? 0),
    ];
    $s = strtotime($form['starts_at']); $en = strtotime($form['ends_at']);

    if ($form['title'] === '' || mb_strlen($form['title']) > 150)  { $errors[] = 'Enter a title of up to 150 characters.'; }
    if (!isset($EVENT_TYPES[$form['type']]))                       { $errors[] = 'Choose a type.'; }
    if (!in_array($form['category'], $INTERESTS, true))            { $errors[] = 'Choose a topic.'; }
    if ($form['description'] === '')                               { $errors[] = 'Add a description.'; }
    if ($form['location'] === '' || mb_strlen($form['location']) > 150) { $errors[] = 'Enter a location of up to 150 characters.'; }
    if (!$s || !$en || $en <= $s)                                  { $errors[] = 'Enter a start time and an end time that is after it.'; }
    if ($form['capacity'] < 1 || $form['capacity'] > 5000)         { $errors[] = 'Capacity must be between 1 and 5000.'; }

    if (!$errors) {
        $start = date('Y-m-d H:i:00', $s); $end = date('Y-m-d H:i:00', $en);
        if ($ev) {
            q('UPDATE events SET title=?, type=?, category=?, description=?, location=?, starts_at=?, ends_at=?, capacity=? WHERE id=?',
              [$form['title'], $form['type'], $form['category'], $form['description'], $form['location'], $start, $end, $form['capacity'], $ev['id']]);
            set_flash('success', 'Event updated.');
        } else {
            q('INSERT INTO events (title, type, category, description, location, starts_at, ends_at, capacity, created_by) VALUES (?,?,?,?,?,?,?,?,?)',
              [$form['title'], $form['type'], $form['category'], $form['description'], $form['location'], $start, $end, $form['capacity'], $me['id']]);
            set_flash('success', 'Event created.');
        }
        redirect('events.php');
    }
}

$events = q_all("SELECT e.*, (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status <> 'cancelled') AS regs
                 FROM events e ORDER BY e.starts_at DESC");

$pageTitle = 'Manage events';
$navKey = 'admin';
require __DIR__ . '/../includes/header.php';
page_head('Manage events', 'Create events, workshops and training sessions, and record who attended.');
admin_tabs('events');
?>
<div class="container">
    <div class="two-col">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Event</th><th>When</th><th>Sign-ups</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($events as $e): ?>
                    <tr>
                        <td><strong><?= e($e['title']) ?></strong><div class="muted small"><?= e($EVENT_TYPES[$e['type']]) ?> &middot; <?= e($e['category']) ?></div></td>
                        <td class="small"><?= e(date('j M Y, g:i A', strtotime($e['starts_at']))) ?></td>
                        <td><?= (int) $e['regs'] ?> / <?= (int) $e['capacity'] ?></td>
                        <td><div class="row">
                            <a class="btn btn-outline btn-sm" href="attendees.php?event=<?= (int) $e['id'] ?>"><?= icon('users') ?> Attendance</a>
                            <a class="icon-btn" href="events.php?edit=<?= (int) $e['id'] ?>" aria-label="Edit <?= e($e['title']) ?>"><?= icon('edit') ?></a>
                            <form method="post" class="inline-form" data-confirm="Delete this event and its registrations?">
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $e['id'] ?>">
                                <button class="icon-btn danger" type="submit" aria-label="Delete <?= e($e['title']) ?>"><?= icon('trash') ?></button></form>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$events): ?><tr><td colspan="4"><?= empty_state('calendar', 'No events yet', 'Create the first one using the form.') ?></td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>

        <form class="card" method="post" action="events.php<?= $ev ? '?edit=' . (int) $ev['id'] : '' ?>" id="event-form">
            <?= csrf_field() ?>
            <h2><?= $ev ? 'Edit event' : 'New event' ?></h2>
            <?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
            <label for="title">Title</label><input type="text" id="title" name="title" value="<?= e($form['title']) ?>" required>
            <div class="form-grid">
                <div><label for="type">Type</label><select id="type" name="type"><?php foreach ($EVENT_TYPES as $k => $l): ?><option value="<?= e($k) ?>" <?= $form['type'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
                <div><label for="category">Topic</label><select id="category" name="category"><?php foreach ($INTERESTS as $t): ?><option <?= $form['category'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
                <div><label for="starts_at">Starts</label><input type="datetime-local" id="starts_at" name="starts_at" value="<?= e(date('Y-m-d\TH:i', strtotime($form['starts_at']))) ?>" required></div>
                <div><label for="ends_at">Ends</label><input type="datetime-local" id="ends_at" name="ends_at" value="<?= e(date('Y-m-d\TH:i', strtotime($form['ends_at']))) ?>" required></div>
            </div>
            <label for="location">Location</label><input type="text" id="location" name="location" value="<?= e($form['location']) ?>" required>
            <label for="capacity">Capacity</label><input type="number" id="capacity" name="capacity" min="1" max="5000" value="<?= (int) $form['capacity'] ?>" required>
            <label for="description">Description</label><textarea id="description" name="description" required><?= e($form['description']) ?></textarea>
            <div class="row" style="margin-top:18px">
                <button class="btn" type="submit"><?= $ev ? 'Save changes' : 'Create event' ?></button>
                <?php if ($ev): ?><a class="btn btn-outline" href="events.php">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

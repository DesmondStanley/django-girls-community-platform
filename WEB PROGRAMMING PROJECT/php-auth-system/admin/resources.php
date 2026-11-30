<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$errors = [];
$editId = (int) ($_GET['edit'] ?? 0);
$res = $editId ? q_one('SELECT * FROM resources WHERE id = ?', [$editId]) : null;
$form = $res ?: ['title' => '', 'description' => '', 'category' => $INTERESTS[0], 'type' => 'tutorial', 'level' => 'beginner', 'url' => ''];

if (is_post()) {
    if (($_POST['action'] ?? '') === 'delete') {
        q('DELETE FROM resources WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
        set_flash('success', 'Resource deleted.');
        redirect('resources.php');
    }

    $form = [
        'title'       => trim($_POST['title'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'category'    => $_POST['category'] ?? '',
        'type'        => $_POST['type'] ?? '',
        'level'       => $_POST['level'] ?? '',
        'url'         => trim($_POST['url'] ?? ''),
    ];
    if ($form['title'] === '' || mb_strlen($form['title']) > 150)  { $errors[] = 'Enter a title of up to 150 characters.'; }
    if ($form['description'] === '')                               { $errors[] = 'Add a short description.'; }
    if (!in_array($form['category'], $INTERESTS, true))            { $errors[] = 'Choose a topic.'; }
    if (!isset($RESOURCE_TYPES[$form['type']]))                    { $errors[] = 'Choose a type.'; }
    if (!isset($LEVELS[$form['level']]))                           { $errors[] = 'Choose a level.'; }
    if (!filter_var($form['url'], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $form['url']) || strlen($form['url']) > 500) {
        $errors[] = 'Enter a full web address starting with http:// or https://.';
    }

    if (!$errors) {
        $vals = [$form['title'], $form['description'], $form['category'], $form['type'], $form['level'], $form['url']];
        if ($res) {
            q('UPDATE resources SET title=?, description=?, category=?, type=?, level=?, url=? WHERE id=?', array_merge($vals, [$res['id']]));
            set_flash('success', 'Resource updated.');
        } else {
            q('INSERT INTO resources (title, description, category, type, level, url) VALUES (?,?,?,?,?,?)', $vals);
            set_flash('success', 'Resource added to the library.');
        }
        redirect('resources.php');
    }
}

$list = q_all('SELECT r.*, (SELECT COUNT(*) FROM resource_progress p WHERE p.resource_id = r.id) AS done FROM resources r ORDER BY r.created_at DESC, r.id DESC');

$pageTitle = 'Manage resources';
$navKey = 'admin';
require __DIR__ . '/../includes/header.php';
page_head('Manage resources', 'Add and organise the tutorials and guides in the learning library.');
admin_tabs('resources');
?>
<div class="container">
    <div class="two-col">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Resource</th><th>Level</th><th>Completed</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($list as $r): ?>
                    <tr>
                        <td><strong><?= e($r['title']) ?></strong><div class="muted small"><?= e($r['category']) ?> &middot; <?= e($RESOURCE_TYPES[$r['type']]) ?></div></td>
                        <td><?= e($LEVELS[$r['level']]) ?></td>
                        <td><?= (int) $r['done'] ?></td>
                        <td><div class="row">
                            <a class="icon-btn" href="<?= e($r['url']) ?>" target="_blank" rel="noopener" aria-label="Open <?= e($r['title']) ?>"><?= icon('link') ?></a>
                            <a class="icon-btn" href="resources.php?edit=<?= (int) $r['id'] ?>" aria-label="Edit <?= e($r['title']) ?>"><?= icon('edit') ?></a>
                            <form method="post" class="inline-form" data-confirm="Delete this resource?">
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <button class="icon-btn danger" type="submit" aria-label="Delete <?= e($r['title']) ?>"><?= icon('trash') ?></button></form>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <form class="card" method="post" action="resources.php<?= $res ? '?edit=' . (int) $res['id'] : '' ?>">
            <?= csrf_field() ?>
            <h2><?= $res ? 'Edit resource' : 'New resource' ?></h2>
            <?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
            <label for="title">Title</label><input type="text" id="title" name="title" value="<?= e($form['title']) ?>" required>
            <label for="url">Web address</label><input type="url" id="url" name="url" value="<?= e($form['url']) ?>" placeholder="https://" required>
            <div class="form-grid">
                <div><label for="category">Topic</label><select id="category" name="category"><?php foreach ($INTERESTS as $t): ?><option <?= $form['category'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
                <div><label for="type">Type</label><select id="type" name="type"><?php foreach ($RESOURCE_TYPES as $k => $l): ?><option value="<?= e($k) ?>" <?= $form['type'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
                <div class="full"><label for="level">Level</label><select id="level" name="level"><?php foreach ($LEVELS as $k => $l): ?><option value="<?= e($k) ?>" <?= $form['level'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
            </div>
            <label for="description">Description</label><textarea id="description" name="description" required><?= e($form['description']) ?></textarea>
            <div class="row" style="margin-top:18px">
                <button class="btn" type="submit"><?= $res ? 'Save changes' : 'Add resource' ?></button>
                <?php if ($res): ?><a class="btn btn-outline" href="resources.php">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

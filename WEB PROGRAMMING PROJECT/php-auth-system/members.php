<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$interest = $_GET['interest'] ?? '';
$mentors  = isset($_GET['mentors']);

$where  = ["status = 'active'"];
$params = [];
if (in_array($interest, $INTERESTS, true)) { $where[] = 'FIND_IN_SET(?, interests)'; $params[] = $interest; }
if ($mentors) { $where[] = 'is_mentor = 1'; }
$members = q_all('SELECT id, full_name, location, skill_level, interests, is_mentor, avatar, role FROM users WHERE ' . implode(' AND ', $where) . ' ORDER BY full_name', $params);

$pageTitle = 'Members';
require __DIR__ . '/includes/header.php';
page_head('Members', 'Meet the people learning and building together.');
?>
<div class="container">
    <form class="toolbar" method="get">
        <div class="search"><?= icon('search') ?><input type="search" placeholder="Search by name or place" aria-label="Search members" data-live-search></div>
        <select name="interest" style="width:auto" aria-label="Filter by interest" data-autosubmit>
            <option value="">All interests</option>
            <?php foreach ($INTERESTS as $t): ?><option value="<?= e($t) ?>" <?= $interest === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select>
        <label class="row" style="margin:0;font-weight:600"><input type="checkbox" name="mentors" value="1" <?= $mentors ? 'checked' : '' ?> data-autosubmit style="accent-color:var(--brand);width:18px;height:18px"> Mentors only</label>
    </form>

    <div class="grid">
        <?php foreach ($members as $m): ?>
            <article class="card member-card" data-search="<?= e(mb_strtolower($m['full_name'] . ' ' . $m['location'] . ' ' . $m['interests'])) ?>">
                <?= avatar($m) ?>
                <h3><a href="profile.php?id=<?= (int) $m['id'] ?>"><?= e($m['full_name']) ?></a></h3>
                <div class="muted small"><?= $m['location'] ? e($m['location']) . ' &middot; ' : '' ?><?= e(ucfirst($m['skill_level'])) ?></div>
                <div class="row" style="justify-content:center">
                    <?php if ($m['role'] === 'admin'): ?><span class="badge badge-brand">Admin</span><?php endif; ?>
                    <?php if ($m['is_mentor']): ?><span class="badge badge-warn">Mentor</span><?php endif; ?>
                </div>
                <div><?= chips(array_slice(interests_of($m), 0, 3)) ?></div>
                <div class="actions"><a class="btn btn-outline btn-sm" href="profile.php?id=<?= (int) $m['id'] ?>">View profile</a></div>
            </article>
        <?php endforeach; ?>
    </div>
    <div data-no-results class="<?= $members ? 'hidden' : '' ?>"><?= empty_state('users', 'No members found', 'Try a different name or clear the filters.') ?></div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

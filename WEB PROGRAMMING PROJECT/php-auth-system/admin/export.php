<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$type = $_GET['type'] ?? '';
$reports = [
    'members' => [
        ['Name', 'Email', 'Role', 'Status', 'Level', 'Interests', 'Mentor', 'Joined', 'Last login'],
        "SELECT full_name, email, role, status, skill_level, interests, IF(is_mentor, 'Yes', 'No'), created_at, last_login FROM users ORDER BY created_at",
    ],
    'registrations' => [
        ['Event', 'Event date', 'Member', 'Email', 'Status', 'Registered at'],
        'SELECT e.title, e.starts_at, u.full_name, u.email, r.status, r.registered_at FROM event_registrations r
         JOIN events e ON e.id = r.event_id JOIN users u ON u.id = r.user_id ORDER BY e.starts_at DESC, u.full_name',
    ],
    'engagement' => [
        ['Member', 'Email', 'Events registered', 'Events attended', 'Lessons completed', 'Discussions', 'Replies'],
        "SELECT u.full_name, u.email,
                (SELECT COUNT(*) FROM event_registrations r WHERE r.user_id = u.id AND r.status <> 'cancelled'),
                (SELECT COUNT(*) FROM event_registrations r WHERE r.user_id = u.id AND r.status = 'attended'),
                (SELECT COUNT(*) FROM resource_progress p WHERE p.user_id = u.id),
                (SELECT COUNT(*) FROM threads t WHERE t.user_id = u.id),
                (SELECT COUNT(*) FROM posts s WHERE s.user_id = u.id)
         FROM users u ORDER BY u.full_name",
    ],
];
if (!isset($reports[$type])) {
    redirect('index.php');
}
[$head, $sql] = $reports[$type];

// Stop spreadsheet programs from running text that starts with = + - or @.
$safe = fn($v) => is_string($v) && $v !== '' && strpos("=+-@\t\r", $v[0]) !== false ? "'" . $v : $v;

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $type . '-' . date('Y-m-d') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // so Excel reads accents correctly
fputcsv($out, $head);
foreach (q($sql)->fetchAll(PDO::FETCH_NUM) as $row) {
    fputcsv($out, array_map($safe, $row));
}
fclose($out);

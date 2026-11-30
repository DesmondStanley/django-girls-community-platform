<?php
// ---------- Output and navigation ----------
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Build a link or asset path that works from the root and from /admin.
function u(string $path): string
{
    return BASE . $path;
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

// ---------- CSRF protection ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

// True for a POST request that carries a valid token. Otherwise sets an error message.
function is_post(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    if (!csrf_valid()) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect(basename($_SERVER['PHP_SELF']) . (($_SERVER['QUERY_STRING'] ?? '') ? '?' . ($_SERVER['QUERY_STRING'] ?? '') : ''));
    }
    return true;
}

// ---------- Login state ----------
// The signed-in member (fresh from the database), or null.
function current_user(bool $reload = false): ?array
{
    static $user = false;
    if ($reload) {
        $user = false;
    }
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (!empty($_SESSION['user_id'])) {
        $row = q_one('SELECT * FROM users WHERE id = ?', [$_SESSION['user_id']]);
        if ($row && $row['status'] === 'active') {
            $user = $row;
        } else {
            unset($_SESSION['user_id']);
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u && $u['role'] === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        if (BASE === '' && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $_SESSION['next'] = basename($_SERVER['REQUEST_URI']);
        }
        set_flash('error', 'Please log in to view that page.');
        redirect(u('login.php'));
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        set_flash('error', 'That page is only for administrators.');
        redirect(u('dashboard.php'));
    }
}

// ---------- One-time messages ----------
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// ---------- Formatting ----------
function time_ago(string $dt): string
{
    $d = time() - strtotime($dt);
    if ($d < 60)     return 'just now';
    if ($d < 3600)   return floor($d / 60) . ' min ago';
    if ($d < 86400)  return floor($d / 3600) . ' hr ago';
    if ($d < 604800) return floor($d / 86400) . ' d ago';
    return date('j M Y', strtotime($dt));
}

function interests_of(?array $user): array
{
    $raw = trim($user['interests'] ?? '');
    return $raw === '' ? [] : explode(',', $raw);
}

function excerpt(string $text, int $len = 140): string
{
    $text = trim(preg_replace('/\s+/', ' ', $text));
    return mb_strlen($text) > $len ? mb_substr($text, 0, $len - 1) . '…' : $text;
}

// Print a paragraph-friendly version of user text (escaped, line breaks kept).
function nl(string $text): string
{
    return nl2br(e($text));
}

function avatar(array $u, string $cls = ''): string
{
    $name = $u['full_name'] ?? '?';
    if (!empty($u['avatar'])) {
        return '<img class="avatar ' . e($cls) . '" src="' . e(u('assets/uploads/avatars/' . $u['avatar']))
             . '" alt="' . e($name) . '">';
    }
    return '<span class="avatar ' . e($cls) . '" aria-hidden="true">'
         . e(strtoupper(mb_substr($name, 0, 1))) . '</span>';
}

// ---------- Profile pictures ----------
// Returns [new file name or null, error message or null].
function save_avatar(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'The picture could not be uploaded. Please try again.'];
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return [null, 'Your picture is larger than 2 MB. Choose a smaller one.'];
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime  = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime]) || @getimagesize($file['tmp_name']) === false) {
        return [null, 'Please upload a JPG, PNG or WebP picture.'];
    }
    $name = bin2hex(random_bytes(12)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], AVATAR_DIR . $name)) {
        return [null, 'The picture could not be saved. Check that the uploads folder is writable.'];
    }
    return [$name, null];
}

function delete_avatar(?string $name): void
{
    if ($name && preg_match('/^[a-f0-9]+\.(jpg|png|webp)$/', $name) && is_file(AVATAR_DIR . $name)) {
        @unlink(AVATAR_DIR . $name);
    }
}

// ---------- Page building blocks ----------
function page_head(string $title, string $sub = '', string $actions = ''): void
{
    echo '<section class="page-head"><div class="container page-head-inner"><div>'
       . '<h1>' . e($title) . '</h1>'
       . ($sub !== '' ? '<p>' . e($sub) . '</p>' : '')
       . '</div>' . ($actions !== '' ? '<div class="page-head-actions">' . $actions . '</div>' : '')
       . '</div></section>';
}

function admin_tabs(string $active): void
{
    $tabs = [
        'index'     => ['Overview',  'chart',    'index.php'],
        'users'     => ['Members',   'users',    'users.php'],
        'events'    => ['Events',    'calendar', 'events.php'],
        'resources' => ['Resources', 'book',     'resources.php'],
        'community' => ['Community', 'message',  'community.php'],
    ];
    echo '<nav class="subtabs container" aria-label="Admin sections">';
    foreach ($tabs as $key => [$label, $ico, $href]) {
        echo '<a href="' . e($href) . '" class="' . ($key === $active ? 'active' : '') . '">'
           . icon($ico) . ' ' . e($label) . '</a>';
    }
    echo '</nav>';
}

function empty_state(string $icon, string $title, string $text, string $action = ''): string
{
    return '<div class="empty">' . icon($icon) . '<h3>' . e($title) . '</h3><p>' . e($text) . '</p>' . $action . '</div>';
}

function chips(array $items): string
{
    $out = '';
    foreach ($items as $i) {
        $out .= '<span class="chip">' . e($i) . '</span>';
    }
    return $out;
}

// ---------- Small inline SVG icons (no external files needed) ----------
function icon(string $name): string
{
    $paths = [
        'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'book'     => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'heart'    => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
        'lock'     => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'user'     => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'grid'     => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'mail'     => '<path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><path d="M22 6l-10 7L2 6"/>',
        'pin'      => '<path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
        'home'     => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
        'message'  => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'award'    => '<circle cx="12" cy="8" r="7"/><path d="M8.21 13.89L7 23l5-3 5 3-1.21-9.12"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'search'   => '<circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'check'    => '<path d="M20 6L9 17l-5-5"/>',
        'x'        => '<path d="M18 6L6 18M6 6l12 12"/>',
        'trash'    => '<path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>',
        'edit'     => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'arrow'    => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'chart'    => '<path d="M18 20V10M12 20V4M6 20v-6"/>',
        'menu'     => '<path d="M3 12h18M3 6h18M3 18h18"/>',
        'link'     => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5M12 15V3"/>',
        'upload'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M17 8l-5-5-5 5M12 3v12"/>',
        'eye'      => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'chevron'  => '<path d="M6 9l6 6 6-6"/>',
        'code'     => '<path d="M16 18l6-6-6-6M8 6l-6 6 6 6"/>',
        'trending' => '<path d="M23 6l-9.5 9.5-5-5L1 18"/><path d="M17 6h6v6"/>',
        'mentor'   => '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><path d="M20 8v6M23 11h-6"/>',
        'done'     => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/>',
        'file'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
        'pinned'   => '<path d="M12 17v5M9 3h6l-1 7 3 3H7l3-3z"/>',
    ];
    $d = $paths[$name] ?? '';
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
         . 'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . $d . '</svg>';
}

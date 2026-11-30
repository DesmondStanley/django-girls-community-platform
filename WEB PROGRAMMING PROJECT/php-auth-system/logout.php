<?php
require __DIR__ . '/includes/bootstrap.php';

// Logging out is done with a POST request that carries the CSRF token.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    // Wipe everything stored in the session, then give the browser a brand-new
    // session id (the old one is deleted) so the confirmation message can be shown.
    $_SESSION = [];
    session_regenerate_id(true);
    set_flash('success', 'You have been logged out securely.');
}

redirect('login.php');
